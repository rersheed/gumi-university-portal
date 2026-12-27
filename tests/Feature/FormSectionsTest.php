<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Applicant;
use App\Models\ApplicationSection;
use App\Models\Lga;
use App\Models\PortalSetting;
use App\Models\Programme;
use App\Models\Staff;
use App\Models\State;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\FeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Referees, A-level results, proposal and guardian are switched on per level by the admin; so are the name and photo locks. */
class FormSectionsTest extends TestCase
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

    /** Saves the setup page as the super admin, with PG set as given and every other level off. */
    private function configure(array $pg, array $locks = ['name' => true, 'photo' => true]): void
    {
        $levels = collect(array_keys(\App\Models\AdmissionSchool::MODES))->map(fn ($key) => [
            'key' => $key,
            'sections' => [
                'referees' => ['mode' => $key === 'PG' ? ($pg['referees'] ?? 'off') : 'off', 'count' => $pg['count'] ?? 2],
                'alevels' => ['mode' => $key === 'PG' ? ($pg['alevels'] ?? 'off') : 'off'],
                'proposal' => ['mode' => $key === 'PG' ? ($pg['proposal'] ?? 'off') : 'off'],
                'guardian' => ['mode' => $key === 'PG' ? ($pg['guardian'] ?? 'off') : 'off'],
            ],
        ])->all();

        $this->actingAs($this->staff('SP/1001'), 'staff')->put('/staff/form-sections', ['levels' => $levels, 'locks' => $locks])->assertSessionHas('success');
    }

    private function applicant(): Applicant
    {
        return Applicant::create([
            'application_no' => 'APP/2627/44001', 'session_id' => AcademicSession::current()->id, 'entry_mode' => 'PG',
            'surname' => 'Lawal', 'first_name' => 'Hauwa', 'email' => 'hauwa@example.com', 'phone' => '08030004444', 'password' => 'Secret123',
            'programme_id' => Programme::where('code', 'MBA')->value('id'),
        ]);
    }

    private function details(array $extra = []): array
    {
        $kaduna = State::where('name', 'Kaduna')->first();

        return [
            'gender' => 'female', 'date_of_birth' => '1990-03-03', 'nationality' => 'Nigeria', 'country_of_residence' => 'Nigeria',
            'phone' => '08030004444', 'state_id' => $kaduna->id, 'lga_id' => Lga::where('state_id', $kaduna->id)->value('id'),
            'address' => '9 Kawo, Kaduna', 'programme_id' => Programme::where('code', 'MBA')->value('id'),
            'nok_name' => 'Sani Lawal', 'nok_relationship' => 'Husband', 'nok_phone' => '08030005555', 'nok_address' => '9 Kawo, Kaduna',
            ...$extra,
        ];
    }

    public function test_only_staff_with_access_configure_the_form(): void
    {
        $this->actingAs($this->staff('JP/2022'), 'staff')->get('/staff/form-sections')->assertForbidden();
        $this->actingAs($this->staff('SP/1001'), 'staff')->get('/staff/form-sections')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Staff/FormSections')
            ->where('locks', ['name' => true, 'photo' => true])
            ->where('levels', fn ($levels) => collect($levels)->firstWhere('key', 'PG')['used_by'] === ['Distance Learning Institute']));

        $this->configure(['referees' => 'required', 'count' => 3]);
        $this->assertSame(['mode' => 'required', 'count' => 3], ApplicationSection::for('PG')['referees']);
        $this->assertSame('off', ApplicationSection::for('UTME')['referees']['mode']);
    }

    public function test_sections_switched_off_are_not_on_the_form(): void
    {
        $applicant = $this->applicant();
        $this->actingAs($applicant, 'applicant')->get('/apply/referees')->assertNotFound();
        $this->actingAs($applicant, 'applicant')->get('/apply/alevels')->assertNotFound();
        $this->actingAs($applicant, 'applicant')->get('/apply')->assertInertia(fn (Assert $p) => $p
            ->where('auth.user.sections', ['referees' => 'off', 'alevels' => 'off', 'proposal' => 'off', 'guardian' => 'off']));
        $this->assertArrayNotHasKey('proposal', $applicant->documentTypes());
    }

    public function test_required_sections_must_be_completed_before_submission(): void
    {
        $this->configure(['referees' => 'required', 'count' => 2, 'alevels' => 'optional', 'proposal' => 'required', 'guardian' => 'required']);
        $applicant = $this->applicant();

        $missing = $applicant->missingItems();
        $this->assertContains('Add 2 referees', $missing);
        $this->assertContains("Add your guardian's details", $missing);
        $this->assertContains('Upload your Thesis / research proposal (PDF)', $missing);
        $this->assertNotContains('Enter your A-level results', $missing, 'A-levels are optional here');

        // Guardian is required on the personal details page.
        $this->actingAs($applicant, 'applicant')->put('/apply/details', $this->details())->assertSessionHasErrors(['guardian_name', 'guardian_phone']);
        $this->actingAs($applicant, 'applicant')->put('/apply/details', $this->details([
            'guardian_name' => 'Alhaji Musa Lawal', 'guardian_relationship' => 'Father', 'guardian_phone' => '08030006666', 'guardian_address' => 'Zaria',
        ]))->assertSessionHasNoErrors();
        $this->assertSame('Alhaji Musa Lawal', $applicant->refresh()->guardian_name);

        // A-levels are optional: saving none moves on to referees.
        $this->actingAs($applicant, 'applicant')->put('/apply/alevels', ['sittings' => []])->assertRedirect('/apply/referees');
        $this->actingAs($applicant, 'applicant')->put('/apply/alevels', ['sittings' => [[
            'exam_type' => 'IJMB', 'exam_year' => 2008, 'exam_number' => 'IJ1234',
            'results' => [['subject' => 'Economics', 'grade' => 'B'], ['subject' => 'Government', 'grade' => 'C']],
        ]]])->assertSessionHasNoErrors()->assertRedirect('/apply/referees');
        $this->assertSame(2, $applicant->alevels()->count());

        // Referees: exactly the number asked for, not the applicant, all different.
        $referee = fn ($n, $email = null) => ['name' => "Referee {$n}", 'occupation' => 'Lecturer', 'email' => $email ?? "ref{$n}@example.com", 'phone' => '0803000000'.$n];
        $this->actingAs($applicant, 'applicant')->put('/apply/referees', ['referees' => [$referee(1)]])->assertSessionHasErrors('referees');
        $this->actingAs($applicant, 'applicant')->put('/apply/referees', ['referees' => [$referee(1), $referee(2, 'hauwa@example.com')]])->assertSessionHasErrors('referees');
        $this->actingAs($applicant, 'applicant')->put('/apply/referees', ['referees' => [$referee(1), $referee(2, 'ref1@example.com')]])->assertSessionHasErrors('referees');
        $this->actingAs($applicant, 'applicant')->put('/apply/referees', ['referees' => [$referee(1), $referee(2)]])->assertSessionHasNoErrors()->assertRedirect('/apply/documents');

        // The proposal must be a PDF.
        $this->actingAs($applicant, 'applicant')->post('/apply/documents', ['type' => 'proposal', 'file' => UploadedFile::fake()->image('proposal.jpg')])->assertSessionHasErrors('file');
        $this->actingAs($applicant, 'applicant')->post('/apply/documents', ['type' => 'proposal', 'file' => UploadedFile::fake()->create('proposal.pdf', 300, 'application/pdf')])->assertSessionHasNoErrors();

        $missing = $applicant->refresh()->missingItems();
        $this->assertNotContains('Add 2 referees', $missing);
        $this->assertNotContains("Add your guardian's details", $missing);
        $this->assertNotContains('Upload your Thesis / research proposal (PDF)', $missing);

        $this->actingAs($applicant, 'applicant')->get('/apply/preview')->assertInertia(fn (Assert $p) => $p
            ->has('referees', 2)->has('alevels', 1)->where('applicant.guardian.name', 'Alhaji Musa Lawal')->where('applicant.next_of_kin.name', 'Sani Lawal'));
    }

    public function test_screening_officers_see_the_new_sections_for_their_check(): void
    {
        $this->configure(['referees' => 'optional', 'alevels' => 'optional']);
        $applicant = $this->applicant();
        $applicant->forceFill(['status' => 'submitted', 'submitted_at' => now()])->save();
        $applicant->alevels()->create(['sitting' => 1, 'exam_type' => 'JUPEB', 'exam_year' => 2010, 'exam_number' => 'J1', 'subject' => 'Economics', 'grade' => 'A']);
        $applicant->referees()->create(['position' => 1, 'name' => 'Dr. Ali', 'occupation' => 'Lecturer', 'email' => 'ali@example.com', 'phone' => '08030000001']);

        $page = fn (string $no) => $this->actingAs($this->staff($no), 'staff')->get("/staff/admissions/{$applicant->getRouteKey()}");
        $page('JP/2023')->assertInertia(fn (Assert $p) => $p->has('alevels', 1)->where('referees', null)); // A-level / degree officer
        $page('JP/2025')->assertInertia(fn (Assert $p) => $p->where('alevels', null)->has('referees', 1)); // other uploads officer
        $page('SP/1014')->assertInertia(fn (Assert $p) => $p->has('alevels', 1)->has('referees', 1)); // whole application
    }

    public function test_name_and_photo_locks_follow_the_setup(): void
    {
        $applicant = $this->applicant();

        // Locked (default): the name stays and a second photo is refused.
        $this->actingAs($applicant, 'applicant')->put('/apply/details', $this->details(['surname' => 'Changed']))->assertSessionHasNoErrors();
        $this->assertSame('Lawal', $applicant->refresh()->surname);
        $this->actingAs($applicant, 'applicant')->post('/apply/photo', ['photo' => UploadedFile::fake()->image('a.jpg', 300, 300)])->assertSessionHasNoErrors();
        $this->actingAs($applicant, 'applicant')->post('/apply/photo', ['photo' => UploadedFile::fake()->image('b.jpg', 300, 300)])->assertSessionHas('error');

        // Unlocked: the applicant edits their name and replaces the photo.
        $this->configure([], ['name' => false, 'photo' => false]);
        $this->assertFalse(PortalSetting::get('lock_applicant_name'));
        $this->actingAs($applicant, 'applicant')->get('/apply/details')->assertInertia(fn (Assert $p) => $p->where('nameLocked', false));
        $this->actingAs($applicant, 'applicant')->put('/apply/details', $this->details(['surname' => 'Lawal-Bello', 'first_name' => 'Hauwa']))->assertSessionHasNoErrors();
        $this->assertSame('Lawal-Bello', $applicant->refresh()->surname);

        $old = $applicant->photo_path;
        $this->actingAs($applicant, 'applicant')->post('/apply/photo', ['photo' => UploadedFile::fake()->image('c.jpg', 300, 300)])->assertSessionHasNoErrors();
        $this->assertNotSame($old, $applicant->refresh()->photo_path);
        Storage::disk('local')->assertMissing($old);
    }

    public function test_next_of_kin_is_required_and_carried_to_the_student_profile(): void
    {
        $applicant = $this->applicant();
        $this->actingAs($applicant, 'applicant')->put('/apply/details', $this->details(['nok_name' => '']))->assertSessionHasErrors('nok_name');
        $this->actingAs($applicant, 'applicant')->put('/apply/details', $this->details())->assertSessionHasNoErrors();

        // The saved date of birth comes back as a plain date the date box can show (it once came back as a full timestamp).
        $this->actingAs($applicant, 'applicant')->get('/apply/details')->assertInertia(fn (Assert $p) => $p
            ->where('applicant.date_of_birth', '1990-03-03')->where('applicant.nok_name', 'Sani Lawal'));

        \App\Models\FeeSchedule::whereHas('feeItem', fn ($q) => $q->where('purpose', 'acceptance'))->delete();
        $applicant->forceFill(['status' => 'admitted', 'admitted_programme_id' => $applicant->programme_id])->save();
        $this->actingAs($applicant, 'applicant')->post('/apply/accept')->assertSessionHas('success');

        $profile = $applicant->refresh()->student->profile;
        $this->assertSame(['Sani Lawal', 'Husband', '08030005555'], [$profile->nok_name, $profile->nok_relationship, $profile->nok_phone]);
    }
}
