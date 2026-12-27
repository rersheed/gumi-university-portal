<?php

namespace Tests\Feature;

use App\Models\AdmissionOffering;
use App\Models\Applicant;
use App\Models\Invoice;
use App\Models\Lga;
use App\Models\Programme;
use App\Models\Staff;
use App\Models\State;
use App\Models\Student;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\FeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PortalAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([ReferenceSeeder::class, AcademicStructureSeeder::class, FeeSeeder::class, StaffSeeder::class]);
    }

    private function staff(string $no): Staff
    {
        return Staff::where('staff_no', $no)->firstOrFail();
    }

    public function test_home_and_sign_in_pages_load(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Home')->where('session.name', '2026/2027')->where('university.institute', 'Distance Learning Institute'));
        foreach (['/apply/login' => 'Apply/Login', '/apply/register' => 'Apply/Register', '/student/login' => 'Student/Login', '/staff/login' => 'Staff/Login'] as $url => $page) {
            $this->get($url)->assertOk()->assertInertia(fn (Assert $p) => $p->component($page));
        }
    }

    public function test_each_school_shows_whether_its_form_is_open(): void
    {
        $this->get('/apply/schools')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Apply/Catalogue')
            ->has('schools', 1)
            ->where('openCount', 1)
            ->where('schools.0.slug', 'undergraduate')
            ->where('schools.0.name', 'Distance Learning Institute')
            ->where('schools.0.open', true));

        $this->get('/programmes')->assertOk()->assertInertia(fn (Assert $p) => $p->where('programmes', fn ($rows) => collect($rows)->contains('slug', 'mba-business-administration')));
        $this->get('/programmes/mba-business-administration')->assertOk();

        // Once the director closes the form, it disappears from the apply portal and nobody can start an application on it.
        \App\Models\AdmissionWindow::query()->update(['is_open' => false]);
        $this->get('/programmes')->assertOk()->assertInertia(fn (Assert $p) => $p->has('programmes', 0));
        $this->get('/programmes/mba-business-administration')->assertNotFound();
        $this->get('/apply/schools')->assertOk()->assertInertia(fn (Assert $p) => $p->has('schools', 0)->where('openCount', 0));
        $this->get('/apply/schools/undergraduate')->assertRedirect('/apply/schools');
        $this->get('/apply/register?school=undergraduate')->assertOk()->assertInertia(fn (Assert $p) => $p->has('schools', 0)->where('school', null));

        $this->post('/apply/register', [
            'school' => 'undergraduate',
            'entry_mode' => 'PG',
            'surname' => 'Bello',
            'first_name' => 'Amina',
            'email' => 'amina.closed@example.com',
            'phone' => '08039876543',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ])->assertForbidden();
    }

    public function test_public_pages_list_programmes_that_are_accepting_applicants(): void
    {
        $this->get('/apply/schools')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('schools.0.programmes', fn ($rows) => collect($rows)->contains('code', 'MBA')));

        $this->get('/apply/schools/undergraduate')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Apply/School')
            ->where('school.programmes', fn ($rows) => collect($rows)->contains(fn ($row) => $row['code'] === 'MBA' && $row['faculty'] === 'Arts and Social Science Programmes' && $row['name'] === 'MBA Business Administration')));

        $this->get('/apply/register?school=undergraduate')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('schools', fn ($schools) => collect(collect($schools)->firstWhere('slug', 'undergraduate')['programmes'])->contains('code', 'MBA')));
    }

    public function test_an_applicant_can_only_choose_a_programme_open_for_their_school(): void
    {
        $this->post('/apply/register', [
            'entry_mode' => 'PG', 'surname' => 'Sule', 'first_name' => 'Halima',
            'email' => 'halima.programmes@example.com', 'phone' => '08031112233', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertRedirect('/apply');

        $applicant = Applicant::where('email', 'halima.programmes@example.com')->firstOrFail();
        $kaduna = State::where('name', 'Kaduna')->firstOrFail();
        $details = [
            'gender' => 'female', 'date_of_birth' => '1990-05-01', 'nationality' => 'Nigeria', 'country_of_residence' => 'Nigeria',
            'phone' => '08031112233', 'state_id' => $kaduna->id, 'lga_id' => Lga::where('state_id', $kaduna->id)->value('id'),
            'address' => '12 Kawo, Kaduna',
            'nok_name' => 'Musa Sule', 'nok_relationship' => 'Brother', 'nok_phone' => '08030001111', 'nok_address' => '3 Ahmadu Bello Way, Kaduna', 
        ];

        // A programme the institute has not opened for this session cannot be chosen.
        $mba = Programme::where('code', 'MBA')->firstOrFail();
        $mpa = Programme::create([
            'department_id' => $mba->department_id, 'name' => 'Public Administration', 'code' => 'MPA', 'award' => 'MPA',
            'level_type' => 'PG', 'duration_years' => 2, 'min_units' => 15, 'max_units' => 24,
        ]);
        $this->actingAs($applicant, 'applicant')->put('/apply/details', [
            ...$details, 'programme_id' => $mpa->id,
        ])->assertSessionHasErrors('programme_id');

        AdmissionOffering::query()->where('programme_id', $mba->id)->where('admission_school_id', $applicant->admission_school_id)->update(['is_open' => false]);
        $this->actingAs($applicant, 'applicant')->put('/apply/details', [
            ...$details, 'programme_id' => $mba->id,
        ])->assertSessionHasErrors('programme_id');

        AdmissionOffering::query()->where('programme_id', $mba->id)->where('admission_school_id', $applicant->admission_school_id)->update(['is_open' => true]);
        $this->actingAs($applicant, 'applicant')->put('/apply/details', [
            ...$details, 'programme_id' => $mba->id,
        ])->assertSessionHasNoErrors()->assertRedirect('/apply/olevels');
    }

    public function test_every_state_has_its_lgas(): void
    {
        $this->assertSame(37, State::count());
        $this->assertSame(774, Lga::count());
        $this->assertSame(0, State::doesntHave('lgas')->count());
        $this->assertSame(44, Lga::whereHas('state', fn ($q) => $q->where('name', 'Kano'))->count());

        $lagos = State::where('name', 'Lagos')->value('id');
        $this->getJson("/lookups/lgas/{$lagos}")->assertOk()->assertJsonCount(20);

        // Re-seeding adds nothing twice.
        $this->seed(ReferenceSeeder::class);
        $this->assertSame(774, Lga::count());
        $this->assertTrue(Lga::where('state_id', $lagos)->where('name', 'Eti-Osa')->exists());
        $this->assertTrue(Lga::whereHas('state', fn ($q) => $q->where('name', 'FCT'))->where('name', 'Municipal Area Council')->exists());
    }

    public function test_old_lga_spellings_are_renamed_without_losing_records(): void
    {
        $lagos = State::where('name', 'Lagos')->value('id');
        $fct = State::where('name', 'FCT')->value('id');

        // A database loaded with the earlier spelling: the row is renamed in place and the applicant keeps it.
        $etiOsa = Lga::where('state_id', $lagos)->where('name', 'Eti-Osa')->first();
        $etiOsa->update(['name' => 'Eti Osa']);
        $applicant = \App\Models\Applicant::create([
            'application_no' => 'APP/2627/55001', 'session_id' => \App\Models\AcademicSession::current()->id, 'entry_mode' => 'PG',
            'surname' => 'Ade', 'first_name' => 'Bola', 'email' => 'bola@example.com', 'phone' => '0803', 'password' => 'Secret123',
            'state_id' => $lagos, 'lga_id' => $etiOsa->id,
        ]);

        // Both spellings present: records move to the current one and the old row is removed.
        $oldAbuja = Lga::create(['state_id' => $fct, 'name' => 'Abuja Municipal']);
        $applicant2 = \App\Models\Applicant::create([
            'application_no' => 'APP/2627/55002', 'session_id' => \App\Models\AcademicSession::current()->id, 'entry_mode' => 'PG',
            'surname' => 'Musa', 'first_name' => 'Ali', 'email' => 'ali@example.com', 'phone' => '0803', 'password' => 'Secret123',
            'state_id' => $fct, 'lga_id' => $oldAbuja->id,
        ]);

        $this->seed(ReferenceSeeder::class);

        $this->assertSame('Eti-Osa', $applicant->refresh()->lga->name);
        $this->assertSame($etiOsa->id, $applicant->lga_id);
        $this->assertSame('Municipal Area Council', $applicant2->refresh()->lga->name);
        $this->assertModelMissing($oldAbuja);
        $this->assertSame(774, Lga::count());
    }

    public function test_guests_are_sent_to_the_right_sign_in_page(): void
    {
        $this->get('/student/results')->assertRedirect('/student/login');
        $this->get('/apply/olevels')->assertRedirect('/apply/login');
        $this->get('/staff/students')->assertRedirect('/staff/login');
        $this->get('/exams/approvals')->assertRedirect('/staff/login');
    }

    public function test_staff_sign_in_with_staff_number(): void
    {
        $this->post('/staff/login', ['login' => 'SP/1214', 'password' => StaffSeeder::DEMO_PASSWORD])->assertRedirect('/staff');
        $this->assertAuthenticatedAs($this->staff('SP/1214'), 'staff');
    }

    public function test_wrong_password_is_rejected_with_a_clear_message(): void
    {
        $this->post('/staff/login', ['login' => 'SP/1214', 'password' => 'nope'])->assertSessionHasErrors('login');
        $this->assertGuest('staff');
    }

    public function test_roles_limit_what_staff_can_open(): void
    {
        $lecturer = $this->staff('SP/1214');
        $this->actingAs($lecturer, 'staff')->get('/staff/fees')->assertForbidden();
        $this->actingAs($lecturer, 'staff')->get('/staff/setup/faculties')->assertForbidden();
        $this->actingAs($lecturer, 'staff')->get('/exams/approvals')->assertForbidden();
        $this->actingAs($lecturer, 'staff')->get('/exams')->assertOk();

        $this->actingAs($this->staff('SP/1031'), 'staff')->get('/staff/fees')->assertOk();
        $this->actingAs($this->staff('SP/1001'), 'staff')->get('/staff/setup/programmes')->assertOk();
        $this->actingAs($this->staff('SP/1201'), 'staff')->get('/staff/allocations')->assertOk();
    }

    public function test_a_student_session_does_not_open_the_staff_portal(): void
    {
        $student = $this->makeStudent();
        $this->actingAs($student, 'student')->get('/student')->assertOk();
        $this->actingAs($student, 'student')->get('/staff')->assertRedirect('/staff/login');
    }

    public function test_students_cannot_see_each_others_receipts(): void
    {
        $a = $this->makeStudent();
        $b = $this->makeStudent('SAGU/26/MBA/1902');
        $invoice = Invoice::create(['reference' => 'SAGUTEST1', 'payable_type' => 'student', 'payable_id' => $a->id, 'session_id' => $a->entry_session_id, 'purpose' => 'school_fees', 'amount' => 1000, 'status' => 'paid', 'paid_at' => now()]);

        $this->actingAs($b, 'student')->get("/pay/{$invoice->reference}/receipt")->assertForbidden();
        $this->actingAs($a, 'student')->get("/pay/{$invoice->reference}/receipt")->assertOk();
    }

    private function makeStudent(string $matric = 'SAGU/26/MBA/1901'): Student
    {
        return Student::create([
            'matric_no' => $matric, 'surname' => 'Test', 'first_name' => 'Student', 'password' => 'Secret123',
            'programme_id' => \App\Models\Programme::where('code', 'MBA')->value('id'),
            'entry_session_id' => \App\Models\AcademicSession::current()->id,
        ]);
    }
}
