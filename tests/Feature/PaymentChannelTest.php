<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Applicant;
use App\Models\Invoice;
use App\Models\Programme;
use App\Models\Student;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaymentChannelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([ReferenceSeeder::class, AcademicStructureSeeder::class]);
        config(['university.payment_gateway' => 'live', 'kasu.gateways.paystack.public_key' => 'pk_test_kasu']);
    }

    public function test_other_fees_open_paystack_and_regular_tuition_uses_pay_pro_when_chosen(): void
    {
        config(['university.tuition_gateway' => 'paypro']);
        $session = AcademicSession::current();
        $applicant = Applicant::create([
            'application_no' => 'APP/2627/88001', 'session_id' => $session->id, 'entry_mode' => 'PG',
            'surname' => 'Sule', 'first_name' => 'Halima', 'email' => 'halima.pay@example.com',
            'phone' => '08031112233', 'password' => 'Secret123',
        ]);
        $application = Invoice::create([
            'reference' => 'APPFEE1', 'payable_type' => 'applicant', 'payable_id' => $applicant->id,
            'session_id' => $session->id, 'purpose' => 'application', 'amount' => 5000, 'status' => 'pending',
        ]);

        $this->actingAs($applicant, 'applicant')->get('/pay/APPFEE1')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Shared/PaystackCheckout')->where('reference', fn ($r) => (bool) preg_match('/^APPFEE1-1-[A-Z0-9]{4}$/', $r))->where('amount', 500000));

        $student = $this->student();
        $tuition = Invoice::create([
            'reference' => 'TUIT1', 'payable_type' => 'student', 'payable_id' => $student->id,
            'session_id' => $session->id, 'purpose' => 'school_fees', 'amount' => 45000, 'status' => 'pending',
        ]);
        $this->actingAs($student, 'student')->get('/pay/TUIT1')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Shared/PayPro')->where('amount', 45000));

        Programme::where('code', 'MBA')->update(['study_mode' => 'professional']);
        $this->actingAs($student->fresh(), 'student')->get("/pay/{$tuition->reference}")->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Shared/PaystackCheckout'));
    }

    public function test_part_time_tuition_opens_paystack(): void
    {
        Programme::where('code', 'MBA')->update(['study_mode' => 'part_time']);
        $student = $this->student();
        Invoice::create([
            'reference' => 'PARTTIME1', 'payable_type' => 'student', 'payable_id' => $student->id,
            'session_id' => AcademicSession::current()->id, 'purpose' => 'school_fees', 'amount' => 30000, 'status' => 'pending',
        ]);

        $this->actingAs($student, 'student')->get('/pay/PARTTIME1')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Shared/PaystackCheckout')->where('amount', 3000000));
    }

    public function test_dli_tuition_uses_paystack_by_default(): void
    {
        $student = $this->student();
        Invoice::create([
            'reference' => 'TUITDLI1', 'payable_type' => 'student', 'payable_id' => $student->id,
            'session_id' => AcademicSession::current()->id, 'purpose' => 'school_fees', 'amount' => 260000, 'status' => 'pending',
        ]);

        $this->actingAs($student, 'student')->get('/pay/TUITDLI1')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Shared/PaystackCheckout')->where('amount', 26000000));
    }

    public function test_without_a_public_key_payers_go_to_the_paystack_hosted_page(): void
    {
        config(['university.gateways.paystack.public_key' => '', 'kasu.gateways.paystack.secret_key' => 'sk_test_fake']);
        \Illuminate\Support\Facades\Http::fake([
            'api.paystack.co/transaction/initialize' => \Illuminate\Support\Facades\Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc123']]),
            // Earlier attempts were abandoned, so a new charge may start.
            'api.paystack.co/transaction/verify/*' => \Illuminate\Support\Facades\Http::response(['status' => true, 'data' => ['status' => 'abandoned']]),
        ]);
        $student = $this->student();
        Invoice::create([
            'reference' => 'TUITDLI2', 'payable_type' => 'student', 'payable_id' => $student->id,
            'session_id' => AcademicSession::current()->id, 'purpose' => 'school_fees', 'amount' => 260000, 'status' => 'pending',
        ]);

        $this->actingAs($student, 'student')->get('/pay/TUITDLI2')->assertRedirect('https://checkout.paystack.com/abc123');

        // From the Pay button (an Inertia request) the browser is told to navigate, not to fetch Paystack by XHR (CORS).
        $this->actingAs($student, 'student')->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => (string) app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request())])->get('/pay/TUITDLI2')
            ->assertStatus(409)->assertHeader('X-Inertia-Location', 'https://checkout.paystack.com/abc123');
        $this->flushHeaders();

                // Abandoning and retrying starts a new attempt with a new reference, which Paystack accepts.
        $first = \App\Models\Invoice::where('reference', 'TUITDLI2')->value('gateway_reference');
        $this->actingAs($student, 'student')->get('/pay/TUITDLI2')->assertRedirect('https://checkout.paystack.com/abc123');
        $this->assertNotSame($first, \App\Models\Invoice::where('reference', 'TUITDLI2')->value('gateway_reference'));
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => $r->url() === 'https://api.paystack.co/transaction/initialize'
            && $r['amount'] === 26000000 && preg_match('/^TUITDLI2-1-[A-Z0-9]{4}$/', $r['reference']) && str_contains($r['callback_url'], '/pay/TUITDLI2/callback')
            && $r->hasHeader('Authorization', 'Bearer sk_test_fake'));
    }

    /** A first-semester payment whose confirmation was lost, then the payer chooses to pay the full session. */
    public function test_an_unconfirmed_payment_is_confirmed_before_any_new_charge(): void
    {
        config(['university.gateways.paystack.secret_key' => 'sk_test_fake']);
        $student = $this->student();
        $invoice = Invoice::create([
            'reference' => 'TUITX1', 'payable_type' => 'student', 'payable_id' => $student->id, 'session_id' => AcademicSession::current()->id,
            'purpose' => 'school_fees', 'amount' => 214500, 'next_amount' => 107250, 'status' => 'pending',
            'gateway' => 'paystack', 'gateway_reference' => 'TUITX1-1-BYK5',
        ]);

        // Paystack is first unreachable, then answers: the earlier attempt was paid ₦107,250.
        $down = true;
        \Illuminate\Support\Facades\Http::fake(function ($request) use (&$down) {
            if ($down) {
                return \Illuminate\Support\Facades\Http::failedConnection();
            }
            if (str_contains($request->url(), '/transaction/verify/TUITX1-1-BYK5')) {
                return \Illuminate\Support\Facades\Http::response(['status' => true, 'data' => ['status' => 'success', 'id' => 555001, 'amount' => 10725000, 'currency' => 'NGN']]);
            }
            if (str_contains($request->url(), '/transaction/verify/')) {
                return \Illuminate\Support\Facades\Http::response(['status' => true, 'data' => ['status' => 'abandoned']]);
            }

            return \Illuminate\Support\Facades\Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/new']]);
        });

        // 1. Coming back from Paystack, the network drops: the payer sees a message, not an error page.
        $this->actingAs($student, 'student')->get('/pay/TUITX1/callback')->assertRedirect()
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'do not pay again'));
        $this->assertSame('pending', $invoice->refresh()->status);

        // While Paystack is unreachable, no new charge is started either.
        $this->actingAs($student, 'student')->get('/pay/TUITX1')->assertRedirect()->assertSessionHas('error', fn ($m) => str_contains($m, 'no payment was started'));

        // 2. Paystack is back and the payer now chooses to pay the full session. The earlier ₦107,250 is confirmed
        //    and recorded first, using the amount Paystack received, and no new Paystack charge is started.
        $down = false;
        $invoice->update(['next_amount' => 214500]); // as the "pay in full" button sets it
        $this->actingAs($student, 'student')->get('/pay/TUITX1')->assertRedirect()->assertSessionHas('success', fn ($m) => str_contains($m, '107,250.00 has been confirmed'));

        $invoice->refresh();
        $this->assertSame('part_paid', $invoice->status);
        $this->assertEquals(107250, $invoice->amount_paid);
        $this->assertTrue($student->hasPaidFeesFor(AcademicSession::current(), 1));
        \Illuminate\Support\Facades\Http::assertNotSent(fn ($r) => str_contains($r->url(), '/transaction/initialize'));

        // 3. Paying again now starts a new charge for the balance only, and the old payment is not counted twice.
        $this->actingAs($student, 'student')->get('/pay/TUITX1')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Shared/PaystackCheckout')->where('amount', 10725000));
        $this->assertSame(1, $invoice->payments()->count());
    }

    private function student(): Student
    {
        return Student::create([
            'matric_no' => 'SAGU/26/MBA/1911', 'surname' => 'Test', 'first_name' => 'Student', 'password' => 'Secret123',
            'programme_id' => Programme::where('code', 'MBA')->value('id'),
            'entry_session_id' => AcademicSession::current()->id,
        ]);
    }
}
