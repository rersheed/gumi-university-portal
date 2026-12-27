<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\ApplicantOlevel;
use App\Models\Programme;
use App\Models\Staff;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\FeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Every Staff portal function is a permission the super administrator can give to anyone. */
class StaffPermissionsTest extends TestCase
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

    private function submittedApplicant(): Applicant
    {
        $applicant = Applicant::create([
            'application_no' => 'APP/2627/66001', 'session_id' => AcademicSession::current()->id, 'entry_mode' => 'PG',
            'surname' => 'Danjuma', 'first_name' => 'Ruth', 'email' => 'ruth@example.com', 'phone' => '08030000009', 'password' => 'Secret123',
            'programme_id' => Programme::where('code', 'MBA')->value('id'),
        ]);
        $applicant->forceFill(['status' => 'submitted', 'submitted_at' => now()])->save();
        ApplicantOlevel::create(['applicant_id' => $applicant->id, 'sitting' => 1, 'exam_type' => 'WAEC', 'exam_year' => 2010, 'exam_number' => '41000001', 'subject' => 'English Language', 'grade' => 'B3']);
        foreach (['olevel', 'degree', 'transcript', 'other_1'] as $type) {
            Storage::disk('local')->put("applicants/{$applicant->id}/{$type}.pdf", 'pdf');
            ApplicantDocument::create(['applicant_id' => $applicant->id, 'type' => $type, 'path' => "applicants/{$applicant->id}/{$type}.pdf", 'original_name' => "{$type}.pdf"]);
        }

        return $applicant->refresh();
    }

    public function test_an_olevel_officer_sees_and_decides_only_the_olevel_check(): void
    {
        $applicant = $this->submittedApplicant();
        $officer = $this->staff('JP/2022');
        $this->assertSame(['screen.olevel'], $officer->effectivePermissions());

        $this->actingAs($officer, 'staff')->get('/staff/admissions')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('filters.status', 'mine')
            ->where('myStages', ['olevel'])
            ->where('counts.mine', 1)
            ->where('applicants.data.0.for_me', ['olevel'])
            ->where('auth.user.permissions', ['screen.olevel']));

        $this->actingAs($officer, 'staff')->get("/staff/admissions/{$applicant->getRouteKey()}")->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('wholeApplication', false)
            ->has('documents', 1)
            ->where('documents.0.check', 'olevel')
            ->has('olevels', 1)
            ->where('checks', fn ($checks) => collect($checks)->where('mine', true)->pluck('key')->all() === ['olevel']));

        // Files outside their check stay closed to them; the O'level upload opens.
        $degree = $applicant->documents()->where('type', 'degree')->first();
        $olevel = $applicant->documents()->where('type', 'olevel')->first();
        $this->actingAs($officer, 'staff')->get("/files/applicant-document/{$degree->id}")->assertNotFound(); // hidden, as for any file you may not open
        $this->actingAs($officer, 'staff')->get("/files/applicant-document/{$olevel->id}")->assertOk();

        // Nothing else in the Staff portal.
        foreach (['/staff/students', '/staff/payments', '/staff/fees', '/staff/reports', '/staff/roles', '/staff/setup/programmes'] as $url) {
            $this->actingAs($officer, 'staff')->get($url)->assertForbidden();
        }

        // The degree officer sees the degree and transcript, not the O'level upload or results.
        $this->actingAs($this->staff('JP/2023'), 'staff')->get("/staff/admissions/{$applicant->getRouteKey()}")->assertInertia(fn (Assert $p) => $p
            ->where('documents', fn ($docs) => collect($docs)->pluck('check')->unique()->values()->all() === ['qualifications'])
            ->where('olevels', null));

        // The registry sees the whole application.
        $this->actingAs($this->staff('SP/1014'), 'staff')->get("/staff/admissions/{$applicant->getRouteKey()}")->assertInertia(fn (Assert $p) => $p
            ->where('wholeApplication', true)->has('documents', 4));
    }

    public function test_the_super_admin_gives_and_removes_single_permissions(): void
    {
        $super = $this->staff('SP/1001');
        $tutor = $this->staff('SP/1229');

        $this->actingAs($tutor, 'staff')->get('/staff/students')->assertForbidden();
        $this->actingAs($super, 'staff')->get('/staff/roles?permission=screen.olevel')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Staff/Roles')
            ->where('staff.data', fn ($rows) => collect($rows)->pluck('staff_no')->contains('JP/2022') && ! collect($rows)->pluck('staff_no')->contains('SP/1229')));

        $this->actingAs($super, 'staff')->put("/staff/roles/{$tutor->id}", [
            'roles' => ['lecturer'], 'permissions' => ['students.view', 'screen.other', 'not.a.permission'], 'status' => 'active',
        ])->assertSessionHasErrors('permissions.2');
        $this->actingAs($super, 'staff')->put("/staff/roles/{$tutor->id}", [
            'roles' => ['lecturer'], 'permissions' => ['students.view', 'screen.other'], 'status' => 'active',
        ])->assertSessionHas('success');

        $tutor->refresh();
        $this->assertTrue($tutor->hasPermission('students.view'));
        $this->assertFalse($tutor->hasPermission('students.edit'));
        $this->actingAs($tutor, 'staff')->get('/staff/students')->assertOk();
        $this->actingAs($tutor, 'staff')->get('/staff/admissions')->assertOk();

        $this->actingAs($super, 'staff')->put("/staff/roles/{$tutor->id}", ['roles' => ['lecturer'], 'permissions' => [], 'status' => 'active'])->assertSessionHas('success');
        $this->actingAs($tutor->refresh(), 'staff')->get('/staff/students')->assertForbidden();
    }

    public function test_only_super_admins_hold_access_management(): void
    {
        $hr = $this->staff('SP/1008');
        $this->actingAs($hr, 'staff')->get('/staff/roles')->assertForbidden();

        // A system administrator has every permission except the super-administrator ones.
        $hr->update(['roles' => ['admin']]);
        $this->assertTrue($hr->refresh()->hasPermission('setup.manage'));
        $this->assertFalse($hr->hasPermission('access.manage'));
        $hr->update(['permissions' => ['access.manage']]);
        $this->assertFalse($hr->refresh()->hasPermission('access.manage'), 'Super-administrator permissions cannot be given individually to others');
    }

    public function test_a_refused_check_opens_the_admission_decision_but_admission_needs_every_check_approved(): void
    {
        $applicant = $this->submittedApplicant();
        $this->actingAs($this->staff('JP/2023'), 'staff')->post("/staff/admissions/{$applicant->id}/review", ['decision' => 'rejected', 'comment' => 'Degree certificate could not be verified.'])->assertRedirect();

        $admissions = app(\App\Services\AdmissionService::class);
        $this->assertContains('admissions', $admissions->openStages($applicant->refresh()->load('reviews')));

        $registry = $this->staff('SP/1014');
        $this->actingAs($registry, 'staff')->post("/staff/admissions/{$applicant->id}/review", ['stage' => 'admissions', 'decision' => 'approved'])->assertSessionHas('error');
        $this->assertSame('under_review', $applicant->refresh()->status);
        $this->actingAs($registry, 'staff')->post("/staff/admissions/{$applicant->id}/review", ['stage' => 'admissions', 'decision' => 'rejected', 'comment' => 'Degree not verified.'])->assertRedirect();
        $this->assertSame('not_admitted', $applicant->refresh()->status);
    }

    public function test_old_single_document_approvals_still_count(): void
    {
        $applicant = $this->submittedApplicant();
        \App\Models\ScreeningReview::create(['applicant_id' => $applicant->id, 'stage' => 'documents', 'decision' => 'approved', 'staff_id' => $this->staff('SP/1014')->id]);

        $this->assertSame(['admissions'], app(\App\Services\AdmissionService::class)->openStages($applicant->load('reviews')));
    }
}
