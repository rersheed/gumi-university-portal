<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\CourseAllocation;
use App\Models\CourseRegistration;
use App\Models\CourseRegistrationLog;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\Invoice;
use App\Models\Programme;
use App\Models\ResultVerification;
use App\Models\ScoreSheet;
use App\Models\Staff;
use App\Models\Student;
use App\Reports\ReportCatalog;
use App\Services\DocumentVerifier;
use App\Services\ScoreSheetService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\FeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Everything carried over from the old kasuedu1 admin and student menus. */
class OldPortalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private AcademicSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([ReferenceSeeder::class, AcademicStructureSeeder::class, FeeSeeder::class, ContentSeeder::class, StaffSeeder::class]);
        $this->session = AcademicSession::current();
    }

    private function staff(string $no): Staff
    {
        return Staff::where('staff_no', $no)->firstOrFail();
    }

    private function student(string $programme = 'MBA', array $attrs = []): Student
    {
        static $n = 1900;
        $n++;

        return Student::create([
            'matric_no' => "SAGU/26/TST/{$n}", 'surname' => 'Test', 'first_name' => 'Student'.$n, 'password' => 'Secret123',
            'gender' => 'female', 'programme_id' => Programme::where('code', $programme)->value('id'),
            'entry_session_id' => $this->session->id, 'current_level' => 700, 'entry_level' => 700, 'entry_mode' => 'PG', ...$attrs,
        ]);
    }

    private function payThroughGateway(Student $student, string $route = '/student/fees/pay', array $data = []): Invoice
    {
        $this->actingAs($student, 'student')->post($route, $data)->assertRedirect();
        $invoice = Invoice::latest('id')->firstOrFail();
        $this->actingAs($student, 'student')->get("/pay/{$invoice->reference}")->assertRedirect();
        $this->actingAs($student, 'student')->get("/pay/{$invoice->reference}/callback")->assertRedirect();

        return $invoice->refresh();
    }

    public function test_pg_students_pay_school_fees_per_semester(): void
    {
        $pg = $this->student();
        $invoice = $this->payThroughGateway($pg, '/student/fees/pay', ['plan' => 'installment']);

        $this->assertSame('part_paid', $invoice->status);
        $this->assertEqualsWithDelta($invoice->amount / 2, $invoice->amount_paid, 0.01);
        $this->assertSame('first', $pg->feeClearance($this->session));
        $this->assertTrue($pg->hasPaidFeesFor($this->session, 1));
        $this->assertFalse($pg->hasPaidFeesFor($this->session, 2));
        $this->actingAs($pg, 'student')->get('/student/courses?semester=2')
            ->assertInertia(fn (Assert $p) => $p->where('blocked', fn ($b) => str_contains($b, 'balance')));

        $invoice = $this->payThroughGateway($pg, '/student/fees/pay', ['plan' => 'full']);
        $this->assertSame('paid', $invoice->status);
        $this->assertCount(2, $invoice->payments);
        $this->actingAs($pg, 'student')->get("/pay/{$invoice->reference}/receipt")->assertOk();
    }

    public function test_bursary_commits_bank_payments_waivers_and_cancels_invoices(): void
    {
        $bursary = $this->staff('SP/1031');
        $student = $this->student();

        $this->actingAs($bursary, 'staff')->post('/staff/payments/invoices', ['matric_no' => $student->matric_no, 'session_id' => $this->session->id, 'purpose' => 'school_fees'])->assertRedirect();
        $invoice = Invoice::where('payable_id', $student->id)->firstOrFail();

        $this->actingAs($bursary, 'staff')->post("/staff/payments/{$invoice->id}/record", ['kind' => 'payment', 'amount' => 50000, 'channel' => 'bank', 'reference' => 'TELLER-001'])->assertSessionHasNoErrors();
        $this->actingAs($bursary, 'staff')->post("/staff/payments/{$invoice->id}/record", ['kind' => 'payment', 'amount' => 1000, 'channel' => 'bank', 'reference' => 'TELLER-001'])->assertSessionHasErrors('reference');
        $this->actingAs($bursary, 'staff')->post("/staff/payments/{$invoice->id}/record", ['kind' => 'waiver', 'amount' => $invoice->refresh()->balance + 1, 'note' => 'Bursar memo'])->assertSessionHasErrors('amount');
        $this->actingAs($bursary, 'staff')->post("/staff/payments/{$invoice->id}/record", ['kind' => 'waiver', 'amount' => $invoice->refresh()->balance, 'note' => 'Staff child waiver, memo BUR/12'])->assertSessionHasNoErrors();

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertTrue($student->hasPaidFeesFor($this->session));
        $this->assertSame(['payment', 'waiver'], $invoice->payments->pluck('kind')->all());

        $other = $this->student();
        $this->actingAs($bursary, 'staff')->post('/staff/payments/invoices', ['matric_no' => $other->matric_no, 'session_id' => $this->session->id, 'purpose' => 'school_fees']);
        $pending = Invoice::where('payable_id', $other->id)->firstOrFail();
        $this->actingAs($bursary, 'staff')->post("/staff/payments/{$pending->id}/cancel", ['reason' => 'Raised in error'])->assertSessionHas('success');
        $this->assertSame('cancelled', $pending->refresh()->status);

        $this->actingAs($this->staff('SP/1214'), 'staff')->post("/staff/payments/{$pending->id}/record", ['kind' => 'waiver', 'amount' => 1, 'note' => 'x'])->assertForbidden();
    }

    public function test_registry_adds_uploads_and_deletes_students(): void
    {
        $ict = $this->staff('SP/1005');
        $mba = Programme::where('code', 'MBA')->first();

        $this->actingAs($ict, 'staff')->post('/staff/students', [
            'surname' => 'Bello', 'first_name' => 'Aisha', 'programme_id' => $mba->id, 'entry_session_id' => $this->session->id,
            'entry_level' => 700, 'current_level' => 700, 'entry_mode' => 'PG', 'residency' => 'indigene',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('SAGU/26/MBA/1001', Student::where('surname', 'Bello')->value('matric_no'));

        $csv = "matric_no,surname,first_name,other_names,gender,date_of_birth,email,phone,programme_code,entry_session,entry_level,current_level,entry_mode,residency,state\n"
            .",Musa,Ibrahim,,male,1986-01-02,musa@example.com,0803,MBA,2026/2027,700,700,PG,indigene,Kaduna\n"
            .",Okafor,Joy,,female,,,,NOPE,2026/2027,700,700,PG,indigene,Lagos\n";
        $file = UploadedFile::fake()->createWithContent('students.csv', $csv);
        $this->actingAs($ict, 'staff')->post('/staff/students/upload', ['file' => $file])->assertSessionHas('import', function ($r) {
            return count($r['created']) === 1 && count($r['errors']) === 1 && str_contains($r['errors'][0], 'Line 3');
        });
        $this->assertSame('SAGU/26/MBA/1002', Student::where('surname', 'Musa')->value('matric_no'));

        $musa = Student::where('surname', 'Musa')->first();
        $this->actingAs($ict, 'staff')->delete("/staff/students/{$musa->id}", ['confirm' => 'wrong'])->assertSessionHasErrors('confirm');
        $this->actingAs($ict, 'staff')->delete("/staff/students/{$musa->id}", ['confirm' => $musa->matric_no])->assertRedirect('/staff/students');
        $this->assertModelMissing($musa);

        $this->actingAs($this->staff('SP/1201'), 'staff')->post('/staff/students', [])->assertForbidden();
    }

    public function test_registration_windows_add_drop_overrides_and_reset(): void
    {
        $student = $this->student();
        $this->payThroughGateway($student);
        $ids = Course::whereIn('code', ['BUAM811', 'BUAM812', 'BUAM813', 'BUAM814', 'BUAM815', 'BUAM817'])->pluck('id')->all();

        $this->session->update(['registration_open' => false]);
        $this->actingAs($student, 'student')->post('/student/courses', ['semester' => 1, 'course_ids' => $ids])->assertSessionHas('error');

        // "Open portal for one student"
        $this->actingAs($this->staff('SP/1014'), 'staff')->post("/staff/students/{$student->id}/access", [
            'type' => 'registration', 'session_id' => $this->session->id, 'expires_at' => now()->addDay()->toDateTimeString(), 'note' => 'Late registration approved',
        ])->assertSessionHas('success');
        $this->actingAs($student, 'student')->post('/student/courses', ['semester' => 1, 'course_ids' => $ids])->assertSessionHasNoErrors();
        $this->assertSame(6, CourseRegistrationLog::where('student_id', $student->id)->where('action', 'added')->where('window', 'override')->count());

        // Add/drop window, history and reset
        $student->overrides()->delete();
        $this->session->update(['add_drop_open' => true, 'add_drop_closes_on' => now()->addWeek()->toDateString()]);
        $this->actingAs($student, 'student')->get('/student/courses')->assertInertia(fn (Assert $p) => $p->where('window', 'add_drop')->where('blocked', null));
        $this->actingAs($student, 'student')->get('/student/courses/history')->assertInertia(fn (Assert $p) => $p->has('sessions', 1));

        $this->actingAs($this->staff('SP/1005'), 'staff')->post("/staff/students/{$student->id}/reset-registration", ['session_id' => $this->session->id, 'semester' => 1])->assertSessionHas('success');
        $this->assertSame(0, CourseRegistration::where('student_id', $student->id)->count());
    }

    public function test_deferment_and_discipline_change_student_status(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')->post('/student/deferment', ['sessions' => 1, 'reason' => 'Hospital admission for surgery and a long recovery period.'])->assertSessionHas('success');
        $deferment = $student->deferments()->firstOrFail();
        $this->actingAs($this->staff('SP/1014'), 'staff')->post("/staff/deferments/{$deferment->id}/decide", ['decision' => 'approved'])->assertSessionHas('success');
        $this->assertSame('deferred', $student->refresh()->status);
        $this->actingAs($this->staff('SP/1014'), 'staff')->post("/staff/deferments/{$deferment->id}/decide", ['decision' => 'ended'])->assertSessionHas('success');
        $this->assertSame('active', $student->refresh()->status);

        $sa = $this->staff('SP/1040');
        $this->actingAs($sa, 'staff')->post('/staff/discipline', ['matric_no' => $student->matric_no, 'offence' => 'Exam malpractice', 'action' => 'rustication', 'starts_on' => now()->toDateString()])->assertSessionHas('success');
        $this->assertSame('suspended', $student->refresh()->status);
        $action = $student->disciplinaryActions()->first();
        $this->actingAs($sa, 'staff')->post("/staff/discipline/{$action->id}/lift")->assertSessionHas('success');
        $this->assertSame('active', $student->refresh()->status);

        // "Enable returning student"
        $student->update(['status' => 'deferred']);
        $this->actingAs($this->staff('SP/1014'), 'staff')->post("/staff/students/{$student->id}/access", ['type' => 'returning', 'session_id' => $this->session->id, 'note' => 'Resumed'])->assertSessionHas('success');
        $this->assertSame('active', $student->refresh()->status);
        $this->assertTrue($student->hasOverride($this->session, 'fees'));
    }

    public function test_hostel_reservation_payment_room_mates_and_expiry(): void
    {
        $hostel = Hostel::create(['name' => 'Queen Amina Hall', 'gender' => 'female', 'price' => 25000]);
        $room = HostelRoom::create(['hostel_id' => $hostel->id, 'block' => 'A', 'room_no' => '1', 'capacity' => 2]);
        $a = $this->student();
        $b = $this->student();
        $c = $this->student();

        $this->actingAs($a, 'student')->post('/student/hostel/reserve', ['hostel_id' => $hostel->id])->assertSessionHas('error'); // fees not paid
        foreach ([$a, $b, $c] as $s) {
            $this->payThroughGateway($s);
        }

        $invoice = $this->payThroughGateway($a, '/student/hostel/reserve', ['hostel_id' => $hostel->id]);
        $this->assertSame('hostel', $invoice->purpose);
        $this->assertSame('confirmed', HostelAllocation::where('student_id', $a->id)->value('status'));

        $this->actingAs($b, 'student')->post('/student/hostel/reserve', ['hostel_id' => $hostel->id])->assertRedirect();
        $this->actingAs($c, 'student')->post('/student/hostel/reserve', ['hostel_id' => $hostel->id])->assertSessionHas('error', fn ($m) => str_contains($m, 'full'));

        $this->actingAs($a, 'student')->get('/student/hostel')->assertInertia(fn (Assert $p) => $p->has('roommates', 1)->where('allocation.status', 'confirmed'));

        // b never pays: the hold expires and the bed goes to c
        HostelAllocation::where('student_id', $b->id)->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($c, 'student')->post('/student/hostel/reserve', ['hostel_id' => $hostel->id])->assertRedirect();
        $this->assertFalse(HostelAllocation::where('student_id', $b->id)->exists());
        $this->assertTrue(HostelAllocation::where('student_id', $c->id)->exists());
    }

    public function test_timetable_evaluation_and_result_verification(): void
    {
        $student = $this->student();
        $this->payThroughGateway($student);
        $course = Course::where('code', 'BUAM811')->first();
        $reg = CourseRegistration::create(['student_id' => $student->id, 'course_id' => $course->id, 'session_id' => $this->session->id, 'semester' => 1, 'level' => 700]);
        $officer = $this->staff('SP/1015');

        $this->actingAs($officer, 'staff')->post('/exams/timetable', [
            'session_id' => $this->session->id, 'semester' => 1, 'course_id' => $course->id, 'exam_date' => now()->addMonth()->toDateString(),
            'starts_at' => '09:00', 'ends_at' => '11:00', 'venue' => 'DLI Examination Centre, Kaduna', 'mode' => 'CBT',
        ])->assertSessionHasNoErrors();
        $this->actingAs($student, 'student')->get('/student/exams/timetable?semester=1')->assertInertia(fn (Assert $p) => $p->has('entries', 1)->where('entries.0.venue', 'DLI Examination Centre, Kaduna'));

        $answers = ['clarity' => 5, 'punctuality' => 4, 'coverage' => 4, 'materials' => 3, 'assessment' => 4, 'availability' => 5];
        $this->actingAs($student, 'student')->post("/student/exams/evaluation/{$reg->id}", ['ratings' => $answers, 'comment' => 'Good'])->assertSessionHas('success');
        $this->actingAs($student, 'student')->post("/student/exams/evaluation/{$reg->id}", ['ratings' => $answers])->assertStatus(422);
        $this->actingAs($officer, 'staff')->get('/exams/evaluations')->assertInertia(fn (Assert $p) => $p->where('courses.0.responses', 1));

        // Publish a score, then the student asks for it to be checked.
        $lecturer = $this->staff('SP/1214');
        CourseAllocation::create(['course_id' => $course->id, 'session_id' => $this->session->id, 'staff_id' => $lecturer->id]);
        $sheets = app(ScoreSheetService::class);
        $sheet = $sheets->forCourse($course, $this->session);
        $sheets->saveScores($sheet, [$reg->id => ['ca' => 10, 'exam' => 30]], $lecturer);
        $sheets->submit($sheet->refresh(), $lecturer);
        $sheets->approve($sheet->refresh(), $this->staff('SP/1201'));
        $sheets->approve($sheet->refresh(), $this->staff('SP/1002'));
        $sheets->publish($sheet->refresh(), $officer);
        $result = $reg->result()->first();
        $this->assertSame('F', $result->grade); // 40 is below the DLI pass mark of 50

        $invoice = $this->payThroughGateway($student, '/student/exams/verification', ['result_id' => $result->id, 'reason' => 'My CA of 25 was recorded as 10.']);
        $this->assertSame('verification', $invoice->purpose);
        $verification = ResultVerification::firstOrFail();
        $this->assertSame('pending', $verification->status);

        $this->actingAs($officer, 'staff')->post("/exams/verifications/{$verification->id}/decide", ['decision' => 'corrected', 'ca' => 25, 'exam' => 30, 'response' => 'CA corrected from the departmental record.'])->assertSessionHas('success');
        $this->assertSame('C', $result->refresh()->grade);
        $this->assertSame('corrected', $verification->refresh()->status);
        $this->assertEquals(3.0, $student->latestStanding()->gpa);
    }

    public function test_reports_render_and_export_for_the_right_roles(): void
    {
        $student = $this->student();
        $this->payThroughGateway($student);
        $registry = $this->staff('SP/1014');
        $bursary = $this->staff('SP/1031');

        foreach (array_keys(ReportCatalog::all()) as $key) {
            $who = str_starts_with($key, 'payments') ? $bursary : $registry;
            $this->actingAs($who, 'staff')->get("/staff/reports/{$key}")->assertOk()->assertInertia(fn (Assert $p) => $p->component('Staff/Reports/Show'));
            $this->actingAs($who, 'staff')->get("/staff/reports/{$key}/export")->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }
        $this->actingAs($registry, 'staff')->get('/staff/reports/payments.list')->assertForbidden();
        $this->actingAs($this->staff('SP/1214'), 'staff')->get('/staff/reports')->assertForbidden();

        $this->actingAs($registry, 'staff')->get('/staff/reports/students.stats?group_by=gender')
            ->assertInertia(fn (Assert $p) => $p->where('rows', fn ($rows) => collect($rows)->last()[0] === 'Total' && collect($rows)->last()[3] === 1));
    }

    public function test_student_forms_info_pages_and_signature_with_qr_verification(): void
    {
        $student = $this->student();

        foreach (['sif', 'medical', 'oath', 'admission-letter'] as $form) {
            $this->actingAs($student, 'student')->get("/student/forms/{$form}")->assertOk()
                ->assertInertia(fn (Assert $p) => $p->component('Student/PrintForm')->where('verifyUrl', DocumentVerifier::url('student_form', "{$form}-{$student->id}")));
        }
        $this->get('/verify/'.DocumentVerifier::code('student_form', "sif-{$student->id}"))->assertInertia(fn (Assert $p) => $p->where('valid', true)->where('document', 'Student form'));

        $this->actingAs($student, 'student')->get('/student/info/exam-rules')->assertInertia(fn (Assert $p) => $p->where('body', fn ($b) => str_contains($b, 'examination card')));
        $this->actingAs($this->staff('SP/1005'), 'staff')->put('/staff/content/pages/exam-rules', ['title' => 'Exam rules', 'body' => 'New rule text'])->assertSessionHas('success');
        $this->actingAs($student, 'student')->get('/student/info/exam-rules')->assertInertia(fn (Assert $p) => $p->where('body', 'New rule text'));

        $this->actingAs($student, 'student')->post('/student/profile/signature', ['signature' => UploadedFile::fake()->image('sig.png', 300, 100)])->assertSessionHas('success');
        $this->actingAs($student, 'student')->post('/student/profile/schools', ['name' => 'Government Girls Secondary School, Kawo', 'qualification' => 'SSCE', 'from_year' => 2017, 'to_year' => 2023])->assertSessionHas('success');
        $this->assertNotNull($student->refresh()->signature_path);
        $this->assertSame(1, $student->schools()->count());
    }

    public function test_fee_rules_copy_between_sessions_and_curriculum_copy(): void
    {
        $bursary = $this->staff('SP/1031');
        $next = AcademicSession::create(['name' => '2027/2028', 'current_semester' => 1]);
        $next->makeCurrent();
        $previous = AcademicSession::where('name', '2026/2027')->first();

        $this->actingAs($bursary, 'staff')->post('/staff/fees/copy', ['from_session_id' => $previous->id, 'increase_percent' => 10])->assertSessionHas('success');
        $tuition = \App\Models\FeeSchedule::where('session_id', $next->id)->whereHas('feeItem', fn ($q) => $q->where('code', 'TUI'))->where('residency', 'indigene')->first();
        $this->assertEquals(220000, $tuition->amount);

        $this->actingAs($bursary, 'staff')->put("/staff/fees/schedules/{$tuition->id}", ['amount' => 225000, 'is_active' => true])->assertSessionHas('success');
        $this->assertEquals(225000, $tuition->refresh()->amount);

        $hod = $this->staff('SP/1201');
        $mba = Programme::where('code', 'MBA')->first();
        $executive = Programme::create([
            'department_id' => $mba->department_id, 'name' => 'Business Administration (Executive)', 'code' => 'EMBA', 'award' => 'MBA',
            'level_type' => 'PG', 'duration_years' => 2, 'min_units' => 15, 'max_units' => 24,
        ]);
        $this->actingAs($hod, 'staff')->post('/staff/curriculum/copy', ['programme_id' => $executive->id, 'from_programme_id' => $mba->id])->assertSessionHas('success');
        $this->assertSame(count(AcademicStructureSeeder::MBA_COURSES), $executive->curriculum()->count());
    }

    public function test_every_new_staff_and_student_page_opens(): void
    {
        $student = $this->student();
        foreach (['/student/courses/history', '/student/exams/timetable', '/student/exams/evaluation', '/student/exams/verification', '/student/info/calendar',
            '/student/info/user-guide', '/student/info/misconduct-penalties', '/student/hostel', '/student/deferment', '/student/fees', '/student/profile'] as $url) {
            $this->actingAs($student, 'student')->get($url)->assertOk();
        }

        $super = $this->staff('SP/1001');
        foreach (['/staff/deferments', '/staff/discipline', '/staff/hostels', '/staff/reports', '/staff/content/pages', '/staff/content/calendar',
            '/staff/payments', '/staff/fees', '/staff/students', '/staff/curriculum', '/staff/setup/sessions', '/staff/data-sync',
            '/exams/timetable', '/exams/verifications', '/exams/evaluations'] as $url) {
            $this->actingAs($super, 'staff')->get($url)->assertOk();
        }
        $this->actingAs($super, 'staff')->get("/staff/students/{$student->id}")->assertRedirect();
        $this->actingAs($super, 'staff')->followingRedirects()->get("/staff/students/{$student->id}")->assertOk();
        $this->actingAs($super, 'staff')->get('/staff/reports/exam-cards?programme='.$student->programme_id.'&level=700')->assertRedirect();
        $this->actingAs($super, 'staff')->followingRedirects()->get('/staff/reports/exam-cards?programme='.$student->programme_id.'&level=700')->assertOk();
    }
}
