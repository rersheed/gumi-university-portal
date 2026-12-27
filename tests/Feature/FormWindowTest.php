<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AdmissionSchool;
use App\Models\Applicant;
use App\Models\AuditLog;
use App\Models\Staff;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\FeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Application forms open and close on set dates, and can be extended by moving the closing date. */
class FormWindowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->seed([ReferenceSeeder::class, AcademicStructureSeeder::class, FeeSeeder::class, StaffSeeder::class]);
    }

    private function director(): Staff
    {
        return Staff::where('staff_no', 'SP/1100')->firstOrFail(); // Director, DLI
    }

    private function setDates(?string $opens, ?string $closes, bool $on = true): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->director(), 'staff')->put('/staff/forms/undergraduate', ['is_open' => $on, 'opens_on' => $opens, 'closes_on' => $closes]);
    }

    private function register(string $email): \Illuminate\Testing\TestResponse
    {
        auth('applicant')->logout(); // sign-up is for guests

        return $this->post('/apply/register', [
            'school' => 'undergraduate', 'entry_mode' => 'PG', 'surname' => 'Date', 'first_name' => 'Test',
            'email' => $email, 'phone' => '08030007777', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ]);
    }

    private function dli(): AdmissionSchool
    {
        return AdmissionSchool::where('code', 'DLI')->with('windows')->firstOrFail();
    }

    public function test_the_form_opens_and_closes_on_its_dates(): void
    {
        $session = AcademicSession::current();

        // Not open yet.
        $this->setDates(now()->addDays(3)->toDateString(), now()->addDays(30)->toDateString())->assertSessionHas('success', fn ($m) => str_contains($m, 'will open on'));
        $this->assertFalse($this->dli()->isAccepting($session));
        $this->register('early@example.com')->assertForbidden();
        $this->get('/apply/schools')->assertInertia(fn (Assert $p) => $p->has('schools', 0)->where('openCount', 0)); // not listed until it opens
        $this->get('/apply/schools/undergraduate')->assertRedirect('/apply/schools');

        // Open now, with a closing date shown to applicants.
        $this->setDates(now()->subDay()->toDateString(), now()->addDays(10)->toDateString())->assertSessionHas('success', fn ($m) => str_contains($m, 'is open until'));
        $this->assertTrue($this->dli()->isAccepting($session));
        $this->get('/apply/schools')->assertInertia(fn (Assert $p) => $p->where('schools.0.open', true)->where('schools.0.closes_on', now()->addDays(10)->format('j M Y')));
        $this->register('ontime@example.com')->assertRedirect('/apply');

        // A closing date before the opening date is refused.
        $this->setDates(now()->toDateString(), now()->subDays(5)->toDateString())->assertSessionHasErrors('closes_on');

        // Only the unit's own officers can change it.
        $this->actingAs(Staff::where('staff_no', 'SP/1214')->first(), 'staff')
            ->put('/staff/forms/undergraduate', ['is_open' => true, 'closes_on' => now()->addYear()->toDateString()])->assertForbidden();
    }

    public function test_after_the_closing_date_nobody_can_apply_or_submit_until_it_is_extended(): void
    {
        $this->setDates(now()->subDays(20)->toDateString(), now()->addDays(2)->toDateString());
        $this->register('late@example.com')->assertRedirect('/apply');
        $applicant = Applicant::where('email', 'late@example.com')->firstOrFail();
        $this->actingAs($applicant, 'applicant')->get('/apply')->assertInertia(fn (Assert $p) => $p->where('deadline.days_left', 2)->where('deadline.closed', null));

        // The closing date passes.
        $this->setDates(now()->subDays(20)->toDateString(), now()->subDay()->toDateString())->assertSessionHas('success', fn ($m) => str_contains($m, 'closed on'));
        $this->register('toolate@example.com')->assertForbidden();
        $this->actingAs($applicant, 'applicant')->get('/apply')->assertInertia(fn (Assert $p) => $p->where('deadline.closed', fn ($m) => str_contains($m, 'closed on')));
        $this->actingAs($applicant, 'applicant')->post('/apply/submit', ['declaration' => true, 'policies' => true, 'privacy' => true])->assertSessionHas('error');
        $this->assertSame('draft', $applicant->refresh()->status);

        // Extending the closing date reopens it and is recorded.
        $this->setDates(now()->subDays(20)->toDateString(), now()->addDays(14)->toDateString())->assertSessionHas('success', fn ($m) => str_starts_with($m, 'Form extended.'));
        $this->assertTrue($this->dli()->isAccepting(AcademicSession::current()));
        $this->register('extended@example.com')->assertRedirect('/apply');
        $this->assertTrue(AuditLog::query()->where('action', 'admission.form.extended')->exists());
        $this->actingAs($applicant, 'applicant')->get('/apply')->assertInertia(fn (Assert $p) => $p->where('deadline.closed', null)->where('deadline.days_left', 14));
    }

    public function test_switching_the_form_off_closes_it_whatever_the_dates(): void
    {
        $this->setDates(null, now()->addMonth()->toDateString(), false)->assertSessionHas('success', fn ($m) => str_contains($m, 'switched off'));
        $this->assertFalse($this->dli()->isAccepting(AcademicSession::current()));
        $this->register('off@example.com')->assertForbidden();

        $this->actingAs($this->director(), 'staff')->get('/staff/forms')->assertInertia(fn (Assert $p) => $p
            ->where('forms.0.window', ['is_open' => false, 'opens_on' => null, 'closes_on' => now()->addMonth()->toDateString(), 'state' => 'off']));
    }
}
