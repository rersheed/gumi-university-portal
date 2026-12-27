<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Enquiry;
use App\Models\FeeItem;
use App\Models\FeeSchedule;
use App\Models\Programme;
use App\Models\Staff;
use App\Notifications\EnquiryReceived;
use App\Services\FeeResolver;
use App\Services\SiteSettings;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\FeeSeeder;
use Database\Seeders\PublicContentSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Public admissions pages: guests see programmes, fees, steps and contact details, all from the database. */
class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->seed([ReferenceSeeder::class, AcademicStructureSeeder::class, FeeSeeder::class, ContentSeeder::class, StaffSeeder::class, PublicContentSeeder::class]);
    }

    private function mba(): Programme
    {
        return Programme::where('code', 'MBA')->firstOrFail();
    }

    private function rule(string $code, array $filters, float $amount): FeeSchedule
    {
        return FeeSchedule::create([
            'fee_item_id' => FeeItem::where('code', $code)->value('id'), 'session_id' => AcademicSession::current()->id,
            'level_type' => null, 'faculty_id' => null, 'programme_id' => null, 'level' => null, 'residency' => null, 'student_type' => null,
            ...$filters, 'amount' => $amount, 'is_active' => true,
        ]);
    }

    public function test_each_public_page_opens_for_a_guest(): void
    {
        $this->get('/programmes')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Public/Programmes')
            ->where('session', '2026/2027')
            ->where('programmes.0.slug', 'mba-business-administration')
            ->where('faculties.0.name', 'Arts and Social Science Programmes')
            ->where('usesUtme', false));
        $this->get('/programmes/mba-business-administration')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Public/ProgrammeShow')
            ->where('programme.display_name', 'MBA Business Administration')
            ->where('programme.entry_modes', ['PG'])
            ->has('programme.study_topics', 9));
        $this->get('/fees-and-how-to-apply')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Public/FeesAndSteps')->has('steps', 6)->where('steps.0.0', 'Choose your programme')
            ->where('requirements', fn ($t) => str_contains($t, "O'level")));
        $this->get('/contact')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Public/Contact')->has('faqs', 4)->has('topics', 4)
            ->where('site.admissions_email', null)); // contact details are never invented
    }

    public function test_the_application_forms_use_the_public_design_and_link_to_programme_pages(): void
    {
        $this->get('/apply/schools')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Apply/Catalogue')
            ->where('applicationFee', 15000)
            ->has('site')
            ->where('schools.0.slug', 'undergraduate')
            ->where('schools.0.programmes.0.slug', 'mba-business-administration'));

        $this->get('/apply/schools/undergraduate')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Apply/School')
            ->where('school.programmes.0.slug', 'mba-business-administration')
            ->where('programmeFees.mba-business-administration.application', 15000)
            ->where('programmeFees.mba-business-administration.school_fees', 200000 + 5000 + 15000 + 20000 + 5000 + 10000 + 5000));

        // A programme hidden from the public pages is still listed on the form, without a link.
        $this->mba()->update(['show_publicly' => false]);
        $this->get('/apply/schools/undergraduate')->assertInertia(fn (Assert $p) => $p->where('school.programmes.0.slug', null));
    }

    public function test_hidden_or_inactive_programmes_are_not_public(): void
    {
        $this->mba()->update(['show_publicly' => false]);
        $this->get('/programmes/mba-business-administration')->assertNotFound();
        $this->get('/programmes')->assertInertia(fn (Assert $p) => $p->has('programmes', 0));

        $this->mba()->update(['show_publicly' => true, 'is_active' => false]);
        $this->get('/programmes/mba-business-administration')->assertNotFound();
        $this->get('/programmes/no-such-programme')->assertNotFound();
    }

    public function test_the_application_fee_is_shown_everywhere_and_null_without_a_rule(): void
    {
        $this->get('/programmes')->assertInertia(fn (Assert $p) => $p
            ->where('applicationFee', 15000)
            ->where('faculties.0.application_fee', 15000)
            ->where('programmes.0.fees.application', 15000));
        $this->get('/programmes/mba-business-administration')->assertInertia(fn (Assert $p) => $p
            ->where('programme.fees.application', 15000)->where('programme.fees.acceptance', 40000));

        FeeSchedule::whereHas('feeItem', fn ($q) => $q->where('purpose', 'application'))->delete();
        $this->get('/programmes')->assertInertia(fn (Assert $p) => $p
            ->where('applicationFee', null)->where('programmes.0.fees.application', null)->where('faculties.0.application_fee', null));
    }

    public function test_the_most_specific_fee_rule_wins_and_residency_is_separate(): void
    {
        $mba = $this->mba()->load('department');
        $session = AcademicSession::current();
        $fees = app(FeeResolver::class);
        $application = fn () => $fees->forProspective($mba, $session, 'application', null)->sum('amount');

        $this->assertEquals(15000, $application()); // general rule
        $this->rule('APP', ['faculty_id' => $mba->department->faculty_id], 18000);
        $this->assertEquals(18000, $application()); // faculty beats general
        $this->rule('APP', ['programme_id' => $mba->id], 20000);
        $this->assertEquals(20000, $application()); // programme beats faculty

        FeeSchedule::whereHas('feeItem', fn ($q) => $q->where('code', 'TUI'))->where('residency', 'non_indigene')->update(['amount' => 260000]);
        $this->get('/programmes/mba-business-administration')->assertInertia(fn (Assert $p) => $p
            ->where('programme.fees.school_fees.indigene', 200000 + 5000 + 15000 + 20000 + 5000 + 10000 + 5000)
            ->where('programme.fees.school_fees.non_indigene', 260000 + 5000 + 15000 + 20000 + 5000 + 10000 + 5000));
    }

    public function test_the_catalogue_refreshes_after_a_fee_rule_changes(): void
    {
        $this->get('/programmes')->assertInertia(fn (Assert $p) => $p->where('applicationFee', 15000));
        FeeSchedule::whereHas('feeItem', fn ($q) => $q->where('code', 'APP'))->where('session_id', AcademicSession::current()->id)->first()->update(['amount' => 17500]);
        $this->get('/programmes')->assertInertia(fn (Assert $p) => $p->where('applicationFee', 17500));

        app(SiteSettings::class)->put(['admissions_phone' => '0803 000 0000']);
        $this->get('/contact')->assertInertia(fn (Assert $p) => $p->where('site.admissions_phone', '0803 000 0000'));
    }

    public function test_the_enquiry_form_validates_stores_notifies_and_ignores_bots(): void
    {
        app(SiteSettings::class)->put(['admissions_email' => 'admissions@example.com']);
        $good = ['name' => 'Bola Ade', 'email' => 'Bola@Example.com', 'topic' => 'programmes', 'message' => 'Is the MBA open to HND holders?'];

        $this->from('/contact')->post('/contact', [...$good, 'topic' => 'gossip', 'message' => 'hi'])->assertSessionHasErrors(['topic', 'message']);
        $this->from('/contact')->post('/contact', $good)->assertRedirect('/contact')->assertSessionHas('success');
        $this->assertSame('bola@example.com', Enquiry::firstOrFail()->email);
        Notification::assertSentOnDemand(EnquiryReceived::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'admissions@example.com');

        // A filled honeypot looks like success but stores nothing.
        $this->from('/contact')->post('/contact', [...$good, 'website' => 'http://spam.example'])->assertSessionHas('success');
        $this->assertSame(1, Enquiry::count());

        // Five a minute.
        for ($i = 0; $i < 3; $i++) {
            $this->from('/contact')->post('/contact', $good);
        }
        $this->from('/contact')->post('/contact', $good)->assertStatus(429);
    }

    public function test_only_staff_with_access_reach_the_website_screens(): void
    {
        $tutor = Staff::where('staff_no', 'SP/1214')->firstOrFail();
        foreach (['/staff/website/programmes', '/staff/website/settings', '/staff/website/faqs', '/staff/website/enquiries'] as $url) {
            $this->actingAs($tutor, 'staff')->get($url)->assertForbidden();
        }

        $ict = Staff::where('staff_no', 'SP/1005')->firstOrFail();
        $this->actingAs($ict, 'staff')->get('/staff/website/settings')->assertOk();
        $this->actingAs($ict, 'staff')->put('/staff/website/settings', ['admissions_email' => 'not-an-email'])->assertSessionHasErrors('admissions_email');
        $this->actingAs($ict, 'staff')->put('/staff/website/settings', ['admissions_email' => 'dli.admissions@gumiuniversity.example', 'admissions_phone' => '+234 803 000 0000'])->assertSessionHasNoErrors();
        $this->assertSame('dli.admissions@gumiuniversity.example', app(SiteSettings::class)->get('admissions_email'));

        // Admissions edit programme pages, questions and the inbox, but not the settings.
        $admissions = Staff::where('staff_no', 'SP/1014')->firstOrFail();
        $this->actingAs($admissions, 'staff')->get('/staff/website/settings')->assertForbidden();
        $this->actingAs($admissions, 'staff')->put("/staff/website/programmes/{$this->mba()->id}", [
            'summary' => 'Updated summary.', 'utme_cutoff' => null, 'entry_modes' => ['PG'], 'study_topics' => ['Finance', ' ', 'Marketing'], 'show_publicly' => true,
        ])->assertSessionHasNoErrors();
        $this->assertSame(['Finance', 'Marketing'], $this->mba()->study_topics);
        $this->get('/programmes/mba-business-administration')->assertInertia(fn (Assert $p) => $p->where('programme.summary', 'Updated summary.'));

        $this->actingAs($admissions, 'staff')->post('/staff/website/faqs', ['question' => 'When does screening start?', 'answer' => 'After the form closes.', 'is_published' => false])->assertSessionHas('success');
        $this->get('/contact')->assertInertia(fn (Assert $p) => $p->has('faqs', 4)); // unpublished questions stay hidden

        $enquiry = Enquiry::create(['name' => 'A', 'email' => 'a@example.com', 'topic' => 'portal', 'message' => 'Cannot sign in at all.', 'status' => 'new']);
        $this->actingAs($admissions, 'staff')->get('/staff/website/enquiries')->assertInertia(fn (Assert $p) => $p->where('counts.new', 1));
        $this->actingAs($admissions, 'staff')->put("/staff/website/enquiries/{$enquiry->id}", ['status' => 'answered'])->assertSessionHas('success');
        $this->assertSame($admissions->id, $enquiry->refresh()->handled_by);
    }
}
