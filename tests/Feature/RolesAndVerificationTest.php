<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Invoice;
use App\Models\Programme;
use App\Models\Staff;
use App\Models\Student;
use App\Services\DocumentVerifier;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\FeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RolesAndVerificationTest extends TestCase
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

    private function student(): Student
    {
        return Student::create([
            'matric_no' => 'SAGU/26/MBA/1901', 'surname' => 'Test', 'first_name' => 'Student', 'password' => 'Secret123',
            'programme_id' => Programme::where('code', 'MBA')->value('id'), 'entry_session_id' => AcademicSession::current()->id,
        ]);
    }

    public function test_only_the_super_admin_opens_roles_and_duties(): void
    {
        $this->actingAs($this->staff('SP/1001'), 'staff')->get('/staff/roles')->assertOk();
        $this->actingAs($this->staff('SP/1008'), 'staff')->get('/staff/roles')->assertForbidden();
        $this->actingAs($this->staff('SP/1005'), 'staff')->get('/staff/roles')->assertForbidden();
    }

    public function test_super_admin_assigns_duties_but_cannot_lock_themselves_out(): void
    {
        $super = $this->staff('SP/1001');
        $lecturer = $this->staff('SP/1214');

        $this->actingAs($super, 'staff')->put("/staff/roles/{$lecturer->id}", ['roles' => ['lecturer', 'ict'], 'status' => 'active'])->assertSessionHas('success');
        $this->assertSame(['lecturer', 'ict'], $lecturer->refresh()->roles);

        $this->actingAs($super, 'staff')->put("/staff/roles/{$super->id}", ['roles' => ['admin'], 'status' => 'active'])->assertSessionHas('error');
        $this->assertTrue($super->refresh()->isSuperAdmin());
    }

    public function test_hr_cannot_hand_out_administrator_roles(): void
    {
        $member = $this->staff('SP/1229');
        $this->actingAs($this->staff('SP/1008'), 'staff')->put("/staff/directory/{$member->id}", [
            'staff_no' => $member->staff_no, 'surname' => $member->surname, 'first_name' => $member->first_name,
            'email' => $member->email, 'cadre' => 'academic', 'status' => 'active', 'roles' => ['lecturer', 'admin', 'super_admin'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['lecturer'], $member->refresh()->roles);
    }

    public function test_ict_corrects_student_records_but_cannot_decide_admissions(): void
    {
        $ict = $this->staff('SP/1005');
        $student = $this->student();

        $this->actingAs($ict, 'staff')->put("/staff/students/{$student->id}", [
            'matric_no' => 'kasu/dli/26/mba/1999', 'surname' => 'Tested', 'first_name' => 'Student', 'status' => 'active',
            'current_level' => 700, 'programme_id' => $student->programme_id, 'residency' => 'indigene', 'reason' => 'Typo on admission list',
        ])->assertSessionHasNoErrors();
        $this->assertSame('SAGU/26/MBA/1999', $student->refresh()->matric_no);

        $this->actingAs($ict, 'staff')->get('/staff/fees')->assertForbidden();
        $this->actingAs($ict, 'staff')->get('/staff/admissions')->assertOk();
    }

    public function test_qr_codes_verify_genuine_documents_and_reject_forgeries(): void
    {
        $student = $this->student();
        $invoice = Invoice::create(['reference' => 'SAGUTEST9', 'payable_type' => 'student', 'payable_id' => $student->id, 'session_id' => $student->entry_session_id, 'purpose' => 'school_fees', 'amount' => 91500, 'status' => 'paid', 'paid_at' => now()]);

        $code = DocumentVerifier::code('receipt', $invoice->reference);
        $this->get("/verify/{$code}")->assertOk()->assertInertia(fn (Assert $p) => $p->component('Verify')->where('valid', true)->where('document', 'Payment receipt'));

        [$payload] = explode('.', $code);
        $this->get("/verify/{$payload}.0000000000aaaaaaaaaa")->assertInertia(fn (Assert $p) => $p->where('valid', false));

        $this->actingAs($student, 'student')->get("/pay/{$invoice->reference}/receipt")
            ->assertInertia(fn (Assert $p) => $p->where('verifyUrl', route('verify', $code)));
    }
}
