<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AdmissionSchool;
use App\Models\AdmissionWindow;
use App\Models\Applicant;
use App\Models\Invoice;
use App\Models\Staff;
use App\Models\UnitAssignment;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\FeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UnitDutiesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([ReferenceSeeder::class, AcademicStructureSeeder::class, FeeSeeder::class, StaffSeeder::class]);
    }

    /** A second form under the university, so the institute's officers can be shown to stay within their own unit. */
    private function otherForm(): AdmissionSchool
    {
        $other = AdmissionSchool::create([
            'code' => 'PGS', 'slug' => 'postgraduate-school', 'kind' => 'school', 'name' => 'Postgraduate School',
            'audience' => 'Masters applicants', 'summary' => 'Campus-based postgraduate programmes.', 'entry_modes' => ['PG'], 'sort' => 5,
        ]);
        AdmissionWindow::create(['session_id' => AcademicSession::current()->id, 'admission_school_id' => $other->id, 'is_open' => false]);

        return $other;
    }

    public function test_the_institute_director_opens_only_the_institute_form(): void
    {
        $this->otherForm();
        $director = Staff::where('staff_no', 'SP/1100')->firstOrFail();
        $lecturer = Staff::where('staff_no', 'SP/1214')->firstOrFail();

        $this->actingAs($lecturer, 'staff')->get('/staff/forms')->assertForbidden();
        $this->actingAs($lecturer, 'staff')->put('/staff/forms/undergraduate', ['is_open' => false])->assertForbidden();

        $this->actingAs($director, 'staff')->get('/staff/forms')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Staff/ApplicationForms')->has('forms', 1));

        $this->actingAs($director, 'staff')->put('/staff/forms/postgraduate-school', ['is_open' => true])->assertForbidden();
        $this->actingAs($director, 'staff')->put('/staff/forms/undergraduate', ['is_open' => false])->assertRedirect();
        $this->assertFalse(AdmissionSchool::where('code', 'DLI')->firstOrFail()->isAccepting(AcademicSession::current()));
        $this->actingAs($director, 'staff')->put('/staff/forms/undergraduate', ['is_open' => true])->assertRedirect();

        $this->actingAs($lecturer, 'staff')->put('/staff/forms/undergraduate/programmes/MBA', ['is_open' => false])->assertForbidden();
        $this->actingAs($director, 'staff')->put('/staff/forms/undergraduate/programmes/MBA', ['is_open' => false])->assertRedirect();
        // MBA was the form's only open programme, so the form leaves the apply pages until a programme is opened again.
        $this->get('/apply/schools/undergraduate')->assertRedirect('/apply/schools');
        $this->get('/apply/schools')->assertInertia(fn (Assert $p) => $p->has('schools', 0));
        $this->actingAs($director, 'staff')->get('/staff/forms')->assertInertia(fn (Assert $p) => $p->where('forms.0.offered', false));

        $this->actingAs($director, 'staff')->put('/staff/forms/undergraduate/programmes/MBA', ['is_open' => true])->assertRedirect();
        $this->get('/apply/schools/undergraduate')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('school.programmes', fn ($rows) => collect($rows)->contains('code', 'MBA')));
    }

    public function test_the_admissions_directorate_can_open_any_form(): void
    {
        $other = $this->otherForm();
        $director = Staff::where('staff_no', 'SP/1007')->firstOrFail();

        $this->actingAs($director, 'staff')->put('/staff/forms/postgraduate-school', ['is_open' => true])->assertRedirect();
        $this->assertTrue($other->fresh()->isAccepting(AcademicSession::current()));
    }

    public function test_unit_bursary_sees_only_its_payments(): void
    {
        $session = AcademicSession::current();
        $dli = AdmissionSchool::where('code', 'DLI')->firstOrFail();
        $other = $this->otherForm();
        $dliApplicant = $this->applicant($dli, 'dli.pay@example.com', 'APP/2627/91001');
        $otherApplicant = $this->applicant($other, 'pg.pay@example.com', 'APP/2627/91002');
        Invoice::create(['reference' => 'PAYDLI1', 'payable_type' => 'applicant', 'payable_id' => $dliApplicant->id, 'session_id' => $session->id, 'purpose' => 'application', 'amount' => 15000, 'status' => 'pending']);
        $otherInvoice = Invoice::create(['reference' => 'PAYPG1', 'payable_type' => 'applicant', 'payable_id' => $otherApplicant->id, 'session_id' => $session->id, 'purpose' => 'application', 'amount' => 8000, 'status' => 'pending']);

        $clerk = Staff::where('staff_no', 'SP/1024')->firstOrFail();
        $this->actingAs($clerk, 'staff')->get('/staff/fees')->assertForbidden();
        $this->actingAs($clerk, 'staff')->get('/staff/payments')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->has('invoices.data', 1)->where('invoices.data.0.reference', 'PAYDLI1'));
        $this->actingAs($clerk, 'staff')->post("/staff/payments/{$otherInvoice->id}/record", [
            'kind' => 'payment', 'amount' => 8000, 'channel' => 'bank', 'reference' => 'TELLER-1',
        ])->assertForbidden();

        $bursary = Staff::where('staff_no', 'SP/1031')->firstOrFail();
        $this->actingAs($bursary, 'staff')->get('/staff/payments')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->has('invoices.data', 2));
    }

    public function test_super_admin_assigns_officers_to_a_directorate(): void
    {
        $admin = Staff::where('staff_no', 'SP/1001')->firstOrFail();
        $planning = AdmissionSchool::where('code', 'DAP')->firstOrFail();
        $officer = Staff::where('staff_no', 'SP/1005')->firstOrFail();

        $this->actingAs($admin, 'staff')->get('/staff/units')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Staff/Units')
                ->where('units', fn ($units) => collect($units)->contains(fn ($u) => $u['code'] === 'DAD' && $u['kind'] === 'directorate')));

        $this->actingAs($admin, 'staff')->put("/staff/units/{$planning->slug}/assign", [
            'director' => [$officer->id],
            'ict' => [],
            'bursary' => [],
        ])->assertRedirect();

        $this->assertTrue(UnitAssignment::query()->where('admission_school_id', $planning->id)->where('staff_id', $officer->id)->where('duty', 'director')->exists());
    }

    private function applicant(AdmissionSchool $school, string $email, string $number): Applicant
    {
        return Applicant::create([
            'application_no' => $number,
            'session_id' => AcademicSession::current()->id,
            'admission_school_id' => $school->id,
            'entry_mode' => $school->entry_modes[0],
            'surname' => 'Bello',
            'first_name' => 'Amina',
            'email' => $email,
            'phone' => '0803'.random_int(1000000, 9999999),
            'password' => 'Secret123',
        ]);
    }
}
