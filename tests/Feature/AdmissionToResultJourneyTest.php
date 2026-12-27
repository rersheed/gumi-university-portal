<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Applicant;
use App\Models\Course;
use App\Models\CourseAllocation;
use App\Models\CourseRegistration;
use App\Models\FeeSchedule;
use App\Models\Invoice;
use App\Models\Lga;
use App\Models\Programme;
use App\Models\ScoreSheet;
use App\Models\SemesterResult;
use App\Models\Staff;
use App\Models\State;
use App\Models\Student;
use App\Notifications\PortalNotice;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\FeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Walks one DLI MBA candidate through all four portals:
 * apply -> screening -> admission -> acceptance fee -> admission letter -> accept -> school fees -> matric number
 * -> course registration -> lecturer scores -> Head of Department / Deputy Director approval -> publication -> GPA.
 */
class AdmissionToResultJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Notification::fake();
        $this->seed([ReferenceSeeder::class, AcademicStructureSeeder::class, FeeSeeder::class, StaffSeeder::class]);
    }

    private function staff(string $no): Staff
    {
        return Staff::where('staff_no', $no)->firstOrFail();
    }

    private function payLatestInvoice(string $guard, $who): Invoice
    {
        $invoice = Invoice::latest('id')->firstOrFail();
        $this->actingAs($who, $guard)->get("/pay/{$invoice->reference}")->assertRedirect(); // to the test gateway
        $this->actingAs($who, $guard)->get("/pay/{$invoice->reference}/callback")->assertRedirect();

        return $invoice->refresh();
    }

    /** @return array<int, string> events emailed to this person, sorted */
    private function emailed($who): array
    {
        $events = Notification::sent($who, PortalNotice::class)->map(fn (PortalNotice $n) => $n->event)->sort()->values()->all();

        return $events;
    }

    private function register(string $email, string $surname = 'Bello', string $first = 'Amina'): Applicant
    {
        $this->post('/apply/register', [
            'entry_mode' => 'PG', 'surname' => $surname, 'first_name' => $first,
            'email' => $email, 'phone' => '08039876543', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertRedirect('/apply');

        return Applicant::where('email', $email)->firstOrFail();
    }

    public function test_full_journey_from_application_to_published_gpa(): void
    {
        $mba = Programme::where('code', 'MBA')->firstOrFail();
        $kaduna = State::where('name', 'Kaduna')->firstOrFail();

        // 1. Applicant creates an account on the DLI form (postgraduate, no JAMB number)
        $this->post('/apply/register', [
            'school' => 'undergraduate', 'entry_mode' => 'PG', 'surname' => 'Sule', 'first_name' => 'Halima',
            'email' => 'halima@example.com', 'phone' => '08031234567', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertRedirect('/apply');
        $applicant = Applicant::where('email', 'halima@example.com')->firstOrFail();
        $this->assertMatchesRegularExpression('#^APP/2627/\d{5}$#', $applicant->application_no);

        // 2. Pays the application fee
        $this->actingAs($applicant, 'applicant')->post('/apply/pay/application')->assertRedirect();
        $this->assertSame('paid', $this->payLatestInvoice('applicant', $applicant)->status);
        $this->assertEquals(15000, Invoice::where('purpose', 'application')->value('amount'));

        // 3. Completes the form. The name given at sign-up cannot be changed here.
        $this->actingAs($applicant, 'applicant')->put('/apply/details', [
            'surname' => 'Changed', 'first_name' => 'Name', 'gender' => 'female', 'date_of_birth' => '1990-05-01',
            'nationality' => 'Nigeria', 'country_of_residence' => 'Nigeria',
            'phone' => '08031234567', 'state_id' => $kaduna->id, 'lga_id' => Lga::where('state_id', $kaduna->id)->value('id'),
            'address' => '12 Kawo, Kaduna', 'programme_id' => $mba->id,
            'nok_name' => 'Musa Sule', 'nok_relationship' => 'Brother', 'nok_phone' => '08030001111', 'nok_address' => '3 Ahmadu Bello Way, Kaduna', 
        ])->assertSessionHasNoErrors()->assertRedirect('/apply/olevels');
        $this->assertSame(['Sule', 'Halima'], [$applicant->refresh()->surname, $applicant->first_name]);
        $this->assertSame('Nigeria', $applicant->country_of_residence);

        $results = collect(['English Language' => 'B3', 'Mathematics' => 'A1', 'Economics' => 'B2', 'Commerce' => 'C4', 'Government' => 'C5'])
            ->map(fn ($g, $s) => ['subject' => $s, 'grade' => $g])->values()->all();
        // Centre name and number are required for each sitting.
        $this->actingAs($applicant, 'applicant')->put('/apply/olevels', ['sittings' => [[
            'exam_type' => 'WAEC', 'exam_year' => 2008, 'exam_number' => '4123456789', 'results' => $results,
        ]]])->assertSessionHasErrors(['sittings.0.centre_name', 'sittings.0.centre_number']);
        $this->actingAs($applicant, 'applicant')->put('/apply/olevels', ['sittings' => [[
            'exam_type' => 'WAEC', 'exam_year' => 2008, 'exam_number' => '4123456789',
            'centre_name' => 'Government Secondary School, Kawo', 'centre_number' => '4110105',
            'results' => collect(['English Language' => 'B3', 'Mathematics' => 'A1', 'Economics' => 'B2', 'Commerce' => 'C4', 'Government' => 'C5'])
                ->map(fn ($g, $s) => ['subject' => $s, 'grade' => $g])->values()->all(),
        ]]])->assertSessionHasNoErrors();

        // The passport photo locks as soon as it is uploaded.
        $this->actingAs($applicant, 'applicant')->post('/apply/photo', ['photo' => UploadedFile::fake()->image('me.jpg', 300, 300)])->assertSessionHasNoErrors();
        $photo = $applicant->refresh()->photo_path;
        $this->actingAs($applicant, 'applicant')->post('/apply/photo', ['photo' => UploadedFile::fake()->image('other.jpg', 300, 300)])->assertSessionHas('error');
        $this->assertSame($photo, $applicant->refresh()->photo_path);

        $this->assertSame(['olevel', 'degree', 'transcript'], array_keys($applicant->requiredDocuments()));
        foreach (array_keys($applicant->requiredDocuments()) as $type) {
            $this->actingAs($applicant, 'applicant')->post('/apply/documents', ['type' => $type, 'file' => UploadedFile::fake()->create("{$type}.pdf", 80, 'application/pdf')])->assertSessionHasNoErrors();
        }
        $this->assertSame([], $applicant->refresh()->missingItems(), 'The PGD certificate and other documents are optional');
        $this->actingAs($applicant, 'applicant')->post('/apply/documents', ['type' => 'pgd_certificate', 'file' => UploadedFile::fake()->create('pgd.pdf', 80, 'application/pdf')])->assertSessionHasNoErrors();
        $this->actingAs($applicant, 'applicant')->post('/apply/documents', ['type' => 'other_1', 'file' => UploadedFile::fake()->create('nysc.pdf', 80, 'application/pdf')])->assertSessionHasNoErrors();
        $this->actingAs($applicant, 'applicant')->post('/apply/documents', ['type' => 'jamb_result', 'file' => UploadedFile::fake()->create('jamb.pdf', 80, 'application/pdf')])->assertSessionHasErrors('type');

        $this->actingAs($applicant, 'applicant')->get('/apply/acknowledgement')->assertNotFound(); // not before submission
        $this->actingAs($applicant, 'applicant')->get('/apply/preview')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('applicant.nationality', 'Nigeria')->has('documents', 5)
                ->where('olevels.0.centre_name', 'Government Secondary School, Kawo')->where('olevels.0.centre_number', '4110105'));
        $this->actingAs($applicant, 'applicant')->post('/apply/submit')->assertSessionHasErrors(['declaration', 'policies', 'privacy']);
        $this->actingAs($applicant, 'applicant')->post('/apply/submit', [
            'declaration' => true, 'policies' => true, 'privacy' => true,
        ])->assertRedirect('/apply');
        $this->assertSame('submitted', $applicant->refresh()->status);

        // After submitting, the applicant prints an acknowledgement slip with basic details only.
        $this->actingAs($applicant, 'applicant')->get('/apply/acknowledgement')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Apply/Acknowledgement')
            ->where('slip.application_no', $applicant->application_no)
            ->where('slip.programme', 'MBA Business Administration')
            ->where('slip', fn ($slip) => collect($slip)->keys()->diff(['application_no', 'name', 'session', 'form', 'entry_mode', 'programme', 'email', 'phone', 'submitted_at', 'photo_url'])->isEmpty()));
        $this->get('/verify/'.\App\Services\DocumentVerifier::code('acknowledgement', $applicant->id))
            ->assertInertia(fn (Assert $p) => $p->where('valid', true)->where('document', 'Application acknowledgement slip'));

        // The printed application form shows exactly what the preview showed.
        $record = ['applicant', 'olevels', 'alevels', 'referees', 'sections', 'documents', 'payments'];
        $preview = $this->actingAs($applicant, 'applicant')->get('/apply/preview')->viewData('page')['props'];
        $printed = $this->actingAs($applicant, 'applicant')->get('/apply/application-form')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Apply/ApplicationForm')->has('statements', 3))
            ->viewData('page')['props'];
        foreach ($record as $key) {
            $this->assertEquals($preview[$key], $printed[$key], "Printed form differs from the preview in: {$key}");
        }

        // 4. Screening: three document checks by three officers, then the admission decision
        $review = fn (string $staffNo, array $data) => $this->actingAs($this->staff($staffNo), 'staff')->post("/staff/admissions/{$applicant->id}/review", $data);
        $review('SP/1214', ['decision' => 'approved'])->assertForbidden(); // an lecturer does not screen
        $review('SP/1201', ['decision' => 'approved'])->assertForbidden(); // a Head of Department has no screening check
        $review('SP/1014', ['stage' => 'admissions', 'decision' => 'approved'])->assertStatus(422); // admission waits for the document checks
        $review('JP/2022', ['stage' => 'qualifications', 'decision' => 'approved'])->assertForbidden(); // the O'level officer cannot verify degrees
        $review('JP/2022', ['decision' => 'approved'])->assertRedirect();
        $review('JP/2023', ['decision' => 'approved'])->assertRedirect();
        $review('JP/2025', ['decision' => 'approved'])->assertRedirect();
        $this->assertSame(['olevel' => 'approved', 'qualifications' => 'approved', 'other' => 'approved', 'admissions' => null],
            app(\App\Services\AdmissionService::class)->decisions($applicant->refresh()->load('reviews')));
        $this->actingAs($this->staff('SP/1014'), 'staff')->post("/staff/admissions/{$applicant->id}/review", ['decision' => 'approved', 'programme_id' => $mba->id])->assertRedirect();
        $this->assertSame('admitted', $applicant->refresh()->status);

        // 5. The admission letter and acceptance both wait for the acceptance fee
        $this->actingAs($applicant, 'applicant')->get('/apply')->assertInertia(fn (Assert $p) => $p->where('acceptanceDue', true));
        $this->actingAs($applicant, 'applicant')->get('/apply/admission-letter')->assertRedirect('/apply')->assertSessionHas('error');
        $this->actingAs($applicant, 'applicant')->post('/apply/accept')->assertSessionHas('error');
        $this->actingAs($applicant, 'applicant')->post('/apply/pay/acceptance')->assertRedirect();
        $this->assertEquals(40000, $this->payLatestInvoice('applicant', $applicant)->amount);
        $this->actingAs($applicant, 'applicant')->get('/apply/admission-letter')->assertOk();
        $this->actingAs($applicant, 'applicant')->post('/apply/accept')->assertSessionHas('success');

        // Accepting gives a student account but no matric number yet: the application number stands in.
        $student = Student::where('applicant_id', $applicant->id)->firstOrFail();
        $this->assertSame($applicant->application_no, $student->matric_no);
        $this->assertFalse($student->hasMatricNumber());
        $this->assertTrue(Hash::check('Secret123', $student->password), 'The applicant password carries over to the student account');
        $this->assertSame('indigene', $student->residency);
        $this->assertSame('Nigeria', $student->nationality);
        $this->assertSame(700, $student->current_level);
        $this->post('/student/login', ['login' => $applicant->application_no, 'password' => 'Secret123'])->assertRedirect('/student');
        $this->actingAs($student, 'student')->get('/student')->assertInertia(fn (Assert $p) => $p->where('student.matric_pending', true));

        // 6. School fees, paid by instalment: the first instalment issues the matric number
        $this->actingAs($student, 'student')->get('/student/courses')->assertInertia(fn (Assert $p) => $p->where('blocked', fn ($b) => str_contains($b, 'school fees')));
        $this->actingAs($student, 'student')->post('/student/fees/pay', ['plan' => 'installment'])->assertRedirect();
        $fees = $this->payLatestInvoice('student', $student);
        $this->assertEquals(200000 + 5000 + 15000 + 20000 + 5000 + 10000 + 5000, $fees->amount);
        $this->assertSame('part_paid', $fees->status);

        $student->refresh();
        $this->assertSame('SAGU/26/MBA/1001', $student->matric_no);
        $this->assertTrue($student->hasMatricNumber());
        $this->assertTrue($student->hasPaidFeesFor(AcademicSession::current(), 1));
        $this->actingAs($applicant->refresh(), 'applicant')->get('/apply')->assertInertia(fn (Assert $p) => $p->where('student.matric_no', 'SAGU/26/MBA/1001'));

        // 7. Course registration: six core courses plus two Finance specialisation courses, 24 units
        $first = ['BUAM811', 'BUAM812', 'BUAM813', 'BUAM814', 'BUAM815', 'BUAM817', 'BUAM851', 'BUAM852'];
        $ids = Course::whereIn('code', $first)->orderBy('code')->pluck('id')->all();
        $this->actingAs($student, 'student')->post('/student/courses', ['semester' => 1, 'course_ids' => array_slice($ids, 1)])->assertSessionHasErrors('course_ids'); // a core course left out
        $this->actingAs($student, 'student')->post('/student/courses', ['semester' => 1, 'course_ids' => $ids])->assertSessionHasNoErrors();
        $this->assertSame(8, CourseRegistration::where('student_id', $student->id)->count());

        // 8. Lecturer enters CA (LMS) and exam scores, then submits
        $tutor = $this->staff('SP/1214');
        $session = AcademicSession::current();
        $marks = [
            'BUAM811' => [25, 50], 'BUAM812' => [20, 42], 'BUAM813' => [10, 30], 'BUAM814' => [15, 40],
            'BUAM815' => [15, 40], 'BUAM817' => [20, 45], 'BUAM851' => [25, 47], 'BUAM852' => [15, 38],
        ];
        foreach ($marks as $code => [$ca, $exam]) {
            $course = Course::where('code', $code)->firstOrFail();
            CourseAllocation::create(['course_id' => $course->id, 'session_id' => $session->id, 'staff_id' => $tutor->id, 'is_coordinator' => true]);
            $reg = CourseRegistration::where('student_id', $student->id)->where('course_id', $course->id)->firstOrFail();

            $this->actingAs($tutor, 'staff')->post("/exams/sheets/{$course->id}/scores", ['scores' => [$reg->id => ['ca' => $ca, 'exam' => $exam]]])->assertSessionHasNoErrors();
            $this->actingAs($tutor, 'staff')->post("/exams/sheets/{$course->id}/submit")->assertRedirect('/exams');
        }
        // Only lecturers assigned to a course can enter its scores
        $quant = Course::where('code', 'BUAM811')->first();
        $this->actingAs($this->staff('SP/1229'), 'staff')->post("/exams/sheets/{$quant->id}/scores", ['scores' => []])->assertForbidden();

        // 9. Approvals: Head of Department, then Dean; the Head of Examinations publishes.
        $sheet = ScoreSheet::where('course_id', $quant->id)->firstOrFail();
        $this->actingAs($tutor, 'staff')->post("/exams/approvals/{$sheet->id}/approve")->assertForbidden();
        foreach (ScoreSheet::all() as $sheet) {
            $this->actingAs($this->staff('SP/1201'), 'staff')->post("/exams/approvals/{$sheet->id}/approve")->assertRedirect();
            $this->assertSame('hod_approved', $sheet->refresh()->status);
            $this->actingAs($this->staff('SP/1002'), 'staff')->post("/exams/approvals/{$sheet->id}/approve")->assertRedirect();
        }
        // Nothing is visible to the student until publication.
        $this->assertSame(0, SemesterResult::count());
        foreach (ScoreSheet::all() as $sheet) {
            $this->assertSame('dean_approved', $sheet->refresh()->status);
            $this->actingAs($this->staff('SP/1015'), 'staff')->post("/exams/approvals/{$sheet->id}/publish")->assertRedirect();
        }

        // 10. GPA (A5 B4 C3 F0, pass mark 50): 811 75 A=15, 812 62 B=12, 813 40 F=0, 814 55 C=9, 815 55 C=9,
        //     817 65 B=12, 851 72 A=15, 852 53 C=9  => 81 / 24 = 3.375, truncated to 3.37
        $sem = SemesterResult::where('student_id', $student->id)->firstOrFail();
        $this->assertSame(24, $sem->tcr);
        $this->assertSame(21, $sem->tce);
        $this->assertSame(81, $sem->tgp);
        $this->assertEquals(3.37, $sem->gpa);
        $this->assertEquals(3.37, $sem->cgpa);
        $this->assertSame(['BUAM813'], $sem->carryovers);
        $this->assertSame('Carry over', $sem->remark);

        $this->actingAs($student, 'student')->get('/student/results')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Student/Results')
            ->has('semesters', 1)
            ->has('semesters.0.courses', 8)
            ->where('overall.class', 'Pass'));

        // 11. The applicant and then the student were emailed at each important step.
        $this->assertSame(
            ['account_created', 'admission_offered', 'application_submitted', 'payment_received', 'payment_received'],
            $this->emailed($applicant)
        );
        $this->assertSame(['matric_issued', 'offer_accepted', 'payment_received'], $this->emailed($student));

        Notification::assertSentTo($applicant, PortalNotice::class, fn (PortalNotice $n) => $n->event === 'account_created'
            && collect($n->facts)->contains(fn ($f) => $f[1] === $applicant->application_no));
        Notification::assertSentTo($student, PortalNotice::class, fn (PortalNotice $n) => $n->event === 'matric_issued'
            && str_contains($n->subject, 'SAGU/26/MBA/1001'));
        Notification::assertSentTo($student, PortalNotice::class, fn (PortalNotice $n) => $n->event === 'payment_received'
            && collect($n->facts)->contains(fn ($f) => $f[0] === 'Balance outstanding')
            && $n->actionUrl === route('payments.receipt', $fees->reference));

        // The email itself renders, with the receipt link.
        $receipt = Notification::sent($applicant, PortalNotice::class)->first(fn (PortalNotice $n) => $n->event === 'payment_received');
        $html = (string) $receipt->toMail($applicant)->render();
        $this->assertStringContainsString($applicant->application_no, $html);
        $this->assertStringContainsString('/receipt', $html);
    }

    public function test_a_foreign_applicant_skips_state_and_lga_of_origin(): void
    {
        $applicant = $this->register('kwame@example.com', 'Mensah', 'Kwame');
        $this->assertSame('undergraduate', $applicant->school->slug, 'The open DLI form is used when none is named');

        $details = [
            'gender' => 'male', 'date_of_birth' => '1988-02-11', 'phone' => '+233201234567',
            'address' => '4 Ring Road, Accra', 'programme_id' => Programme::where('code', 'MBA')->value('id'),
            'nok_name' => 'Musa Sule', 'nok_relationship' => 'Brother', 'nok_phone' => '08030001111', 'nok_address' => '3 Ahmadu Bello Way, Kaduna', 
        ];
        $this->actingAs($applicant, 'applicant')->put('/apply/details', $details)->assertSessionHasErrors(['nationality', 'country_of_residence']);
        $this->actingAs($applicant, 'applicant')->put('/apply/details', [...$details, 'nationality' => 'Ghana', 'country_of_residence' => 'Ghana'])
            ->assertSessionHasNoErrors();
        $this->assertNull($applicant->refresh()->state_id);
        $this->assertNull($applicant->lga_id);
        $this->assertNotContains('Complete your personal details', $applicant->missingItems());

        // A Nigerian must give a state and an LGA of origin, wherever they live.
        $this->actingAs($applicant, 'applicant')->put('/apply/details', [...$details, 'nationality' => 'Nigeria', 'country_of_residence' => 'Ghana'])
            ->assertSessionHasErrors('state_id');
        $this->actingAs($applicant, 'applicant')->put('/apply/details', [...$details, 'nationality' => 'Nigeria', 'country_of_residence' => 'Ghana', 'state_id' => State::where('name', 'Lagos')->value('id')])
            ->assertSessionHasErrors('lga_id');
    }

    public function test_admissions_staff_release_a_locked_photo_and_correct_the_name(): void
    {
        $applicant = $this->register('amina@example.com');
        $this->actingAs($applicant, 'applicant')->post('/apply/photo', ['photo' => UploadedFile::fake()->image('me.jpg', 300, 300)]);
        $this->assertNotNull($applicant->refresh()->photo_path);

        $this->actingAs($this->staff('SP/1214'), 'staff')->post("/staff/admissions/{$applicant->id}/release-photo", ['reason' => 'Wrong photo'])->assertForbidden();
        $this->actingAs($this->staff('JP/2022'), 'staff')->post("/staff/admissions/{$applicant->id}/release-photo", ['reason' => 'Wrong photo'])->assertForbidden(); // O'level checks only
        $this->actingAs($this->staff('JP/2025'), 'staff')->post("/staff/admissions/{$applicant->id}/release-photo")->assertSessionHasErrors('reason');
        $this->actingAs($this->staff('JP/2025'), 'staff')->post("/staff/admissions/{$applicant->id}/release-photo", ['reason' => 'Applicant uploaded the wrong photo'])->assertSessionHas('success');
        $this->assertNull($applicant->refresh()->photo_path);

        $this->actingAs($applicant, 'applicant')->post('/apply/photo', ['photo' => UploadedFile::fake()->image('right.jpg', 300, 300)])->assertSessionHasNoErrors();
        $this->assertNotNull($applicant->refresh()->photo_path);

        $this->actingAs($this->staff('JP/2025'), 'staff')->put("/staff/admissions/{$applicant->id}/record", ['surname' => 'X', 'first_name' => 'Y', 'email' => 'amina@example.com', 'phone' => '0803', 'reason' => 'x'])->assertForbidden();
        $this->actingAs($this->staff('SP/1014'), 'staff')->put("/staff/admissions/{$applicant->id}/record", [
            'surname' => 'Bello-Musa', 'first_name' => 'Amina', 'email' => 'amina@example.com', 'phone' => '08039876543', 'reason' => 'Name on degree certificate',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Bello-Musa', $applicant->refresh()->surname);
    }

    public function test_screening_queries_and_refusals_are_emailed(): void
    {
        $applicant = $this->register('query@example.com');
        $applicant->forceFill(['status' => 'submitted', 'submitted_at' => now(), 'programme_id' => Programme::where('code', 'MBA')->value('id')])->save();
        $docs = $this->staff('JP/2022');

        $this->actingAs($docs, 'staff')->post("/staff/admissions/{$applicant->id}/review", ['decision' => 'query', 'comment' => 'Upload a clearer degree transcript.'])->assertRedirect();
        Notification::assertSentTo($applicant, PortalNotice::class, fn (PortalNotice $n) => $n->event === 'application_query'
            && collect($n->lines)->contains(fn ($l) => str_contains($l, 'clearer degree transcript')));

        // An approval of an intermediate check is not emailed; a final refusal is.
        foreach (['JP/2022', 'JP/2023', 'JP/2025'] as $officer) {
            $this->actingAs($this->staff($officer), 'staff')->post("/staff/admissions/{$applicant->id}/review", ['decision' => 'approved'])->assertRedirect();
        }
        $this->assertSame(['account_created', 'application_query'], $this->emailed($applicant));

        $this->actingAs($this->staff('SP/1014'), 'staff')->post("/staff/admissions/{$applicant->id}/review", ['decision' => 'rejected', 'comment' => 'Third class degree without a PGD.'])->assertRedirect();
        $this->assertSame(['account_created', 'admission_not_offered', 'application_query'], $this->emailed($applicant));
    }

    public function test_a_mail_failure_does_not_block_the_portal(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1]);
        Notification::swap(app(\Illuminate\Notifications\ChannelManager::class));

        $applicant = $this->register('nomail@example.com');
        $this->assertSame('nomail@example.com', $applicant->email, 'The account is created even though the welcome email could not be sent');
    }

    public function test_without_an_acceptance_fee_rule_the_letter_and_offer_are_open(): void
    {
        FeeSchedule::whereHas('feeItem', fn ($q) => $q->where('purpose', 'acceptance'))->delete();
        $mba = Programme::where('code', 'MBA')->value('id');
        $applicant = Applicant::create([
            'application_no' => 'APP/2627/77001', 'session_id' => AcademicSession::current()->id, 'entry_mode' => 'PG',
            'surname' => 'Ali', 'first_name' => 'Musa', 'email' => 'musa.ali@example.com', 'phone' => '08030000001', 'password' => 'Secret123',
            'programme_id' => $mba,
        ]);
        $applicant->forceFill(['status' => 'admitted', 'admitted_programme_id' => $mba])->save();

        $this->actingAs($applicant, 'applicant')->get('/apply/admission-letter')->assertOk();
        $this->actingAs($applicant, 'applicant')->post('/apply/accept')->assertSessionHas('success');
        $this->assertSame('APP/2627/77001', $applicant->refresh()->student->matric_no);
    }
}
