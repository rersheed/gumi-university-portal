<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\Invoice;
use App\Models\Student;
use App\Services\InvoiceService;
use App\Services\Payments\GatewayRouter;
use App\Services\Payments\GatewayUnavailableException;
use App\Services\Payments\PaystackGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(private GatewayRouter $router, private InvoiceService $invoices)
    {
    }

    /**
     * Off-site checkouts use Inertia::location: the Pay button is an Inertia (XHR) request, and following a plain
     * redirect to checkout.paystack.com from XHR is blocked by the browser (CORS). This makes the browser navigate instead.
     */
    public function checkout(Invoice $invoice): RedirectResponse|Response|\Symfony\Component\HttpFoundation\Response
    {
        $payer = $this->authorisePayer($invoice);

        if ($invoice->status === 'paid') {
            return redirect($this->portalHome($invoice))->with('success', 'This invoice is already paid.');
        }
        if ($invoice->status === 'cancelled') {
            return redirect($this->portalHome($invoice))->with('error', 'This invoice was cancelled by the Bursary.');
        }
        if (! $invoice->next_amount) {
            $invoice->update(['next_amount' => $invoice->balance]);
        }

        // Never start a new charge while an earlier Paystack attempt might have been paid but not yet confirmed
        // (e.g. the payer's connection dropped on the way back). Confirm it first; this prevents paying twice.
        if (! $this->router->testing()) {
            try {
                $confirmed = $this->confirmEarlierAttempt($invoice);
            } catch (GatewayUnavailableException $e) {
                report($e);

                return redirect($this->portalHome($invoice))->with('error', 'Paystack cannot be reached right now, so no payment was started. Please try again in a few minutes.');
            }
            if ($confirmed) {
                $invoice->refresh();

                return redirect($this->portalHome($invoice))->with('success', 'Your earlier payment of ₦'.number_format($confirmed, 2).' has been confirmed'
                    .($invoice->status === 'paid' ? '. Nothing more is due on this invoice.' : '. Pay again only for the balance shown.'));
            }
        }

        $channel = $this->router->testing() ? 'fake' : $this->router->channel($invoice);
        $invoice->update([
            'gateway' => $channel,
            'gateway_reference' => $channel === 'fake' ? null : $this->router->reference($invoice),
        ]);

        if ($channel === 'paystack') {
            $key = (string) config('university.gateways.paystack.public_key');
            if ($key === '') {
                if ((string) config('university.gateways.paystack.secret_key') === '') {
                    return redirect($this->portalHome($invoice))->with('error', 'Paystack is not configured yet.');
                }
                // No public key: send the payer to Paystack's hosted payment page instead of the in-page pop-up.
                try {
                    return Inertia::location(app(\App\Services\Payments\PaystackGateway::class)
                        ->checkoutUrl($invoice, $payer->email ?: 'payments@gumiuniversity.example', route('payments.callback', $invoice)));
                } catch (\Throwable $e) {
                    report($e);

                    return redirect($this->portalHome($invoice))->with('error', $e instanceof \RuntimeException
                        ? $e->getMessage().'. Please try again.'
                        : 'We could not reach Paystack. Please try again in a few minutes.');
                }
            }

            return Inertia::render('Shared/PaystackCheckout', [
                'publicKey' => $key,
                'email' => $payer->email ?: 'payments@gumiuniversity.example',
                'amount' => (int) round(($invoice->next_amount ?: $invoice->balance) * 100),
                'reference' => $invoice->gateway_reference,
                'label' => $invoice->purpose_label,
                'callbackUrl' => route('payments.callback', $invoice),
                'returnUrl' => $this->portalHome($invoice),
            ]);
        }

        if ($channel === 'paypro') {
            return Inertia::render('Shared/PayPro', [
                'reference' => $invoice->gateway_reference,
                'amount' => $invoice->next_amount ?: $invoice->balance,
                'label' => $invoice->purpose_label,
                'checkoutUrl' => app(\App\Services\Payments\PayProGateway::class)->checkoutUrl($invoice, $payer->email ?: 'payments@gumiuniversity.example', route('payments.callback', $invoice)),
                'returnUrl' => $this->portalHome($invoice),
            ]);
        }

        return Inertia::location(route('payments.fake', ['invoice' => $invoice->reference, 'return' => route('payments.callback', $invoice)]));
    }

    public function callback(Invoice $invoice): RedirectResponse
    {
        $this->authorisePayer($invoice);

        $gateway = $this->router->driver($invoice);

        if ($gateway instanceof PaystackGateway) {
            try {
                $confirmed = $this->confirmEarlierAttempt($invoice);
            } catch (GatewayUnavailableException $e) {
                report($e);

                return redirect($this->portalHome($invoice))->with('error', 'We could not reach Paystack to confirm your payment. If you were debited, do not pay again: '
                    .'open this page later or click Pay, and your payment will be confirmed first. Reference '.$invoice->reference.'.');
            }
            if ($confirmed === null && $invoice->refresh()->status === 'paid') {
                return redirect($this->portalHome($invoice))->with('success', 'Payment received. Reference '.$invoice->reference.'.');
            }
            if ($confirmed === null) {
                return redirect($this->portalHome($invoice))->with('error', 'We could not confirm that payment. If you were debited, keep your receipt and contact the Bursary with reference '.$invoice->reference.'.');
            }

            return redirect($this->portalHome($invoice))->with('success', 'Payment received. Reference '.$invoice->reference.'.');
        }

        $gatewayRef = $gateway->verify($invoice);
        if (! $gatewayRef) {
            return redirect($this->portalHome($invoice))->with('error', 'We could not confirm that payment. If you were debited, keep your receipt and contact the Bursary with reference '.$invoice->reference.'.');
        }

        $this->invoices->markPaid($invoice, $gateway->name(), $gatewayRef);

        return redirect($this->portalHome($invoice))->with('success', 'Payment received. Reference '.$invoice->reference.'.');
    }

    /**
     * Checks the invoice's last Paystack attempt and records it if Paystack says it was paid, using the amount
     * Paystack actually received. Returns that amount, or null if there was nothing new to record.
     */
    private function confirmEarlierAttempt(Invoice $invoice): ?float
    {
        $attempt = $invoice->gateway_reference;
        if ($invoice->gateway !== 'paystack' || ! $attempt || ! str_starts_with($attempt, $invoice->reference.'-')) {
            return null;
        }

        $paid = app(PaystackGateway::class)->lookup($invoice, $attempt);
        if (! $paid || \App\Models\InvoicePayment::query()->where('invoice_id', $invoice->id)->where('reference', $paid['id'])->exists()) {
            return null; // not paid, or already recorded
        }

        // Record what was received, up to the balance; anything above it is flagged for the Bursary to refund.
        $amount = min($paid['amount'], $invoice->balance);
        if ($amount > 0) {
            $this->invoices->recordPayment($invoice, $amount, 'paystack', $paid['id']);
        }
        if ($paid['amount'] - $amount > 0.001) {
            \App\Models\AuditLog::record('payment.overpaid', $invoice, ['paystack_id' => $paid['id'], 'received' => $paid['amount'], 'applied' => $amount]);
        }

        return $paid['amount'];
    }

    public function receipt(Invoice $invoice): Response
    {
        $this->authorisePayer($invoice);
        abort_unless(in_array($invoice->status, ['paid', 'part_paid'], true), 404);

        $invoice->load(['items', 'session', 'payable', 'payments']);
        $payer = $invoice->payable;

        return Inertia::render('Shared/Receipt', [
            'invoice' => $invoice,
            'payer' => [
                'name' => $payer->full_name,
                'identifier' => $payer->matric_no ?? $payer->application_no,
                'programme' => $payer instanceof Student ? $payer->programme?->display_name : ($payer->admittedProgramme ?? $payer->programme)?->display_name,
            ],
            'backUrl' => $this->portalHome($invoice),
            'verifyUrl' => \App\Services\DocumentVerifier::url('receipt', $invoice->reference),
        ]);
    }

    /** Test gateway page. Only reachable when PAYMENT_GATEWAY=fake. */
    public function fakePage(Request $request, string $invoice): Response
    {
        abort_unless(config('university.payment_gateway') === 'fake', 404);
        $model = Invoice::query()->where('reference', $invoice)->with('items')->firstOrFail();
        $this->authorisePayer($model);

        return Inertia::render('Shared/TestGateway', [
            'invoice' => $model,
            'returnUrl' => $request->query('return', route('payments.callback', $model)),
        ]);
    }

    public function fakeApprove(Request $request, string $invoice): RedirectResponse
    {
        abort_unless(config('university.payment_gateway') === 'fake', 404);
        $model = Invoice::query()->where('reference', $invoice)->firstOrFail();
        $this->authorisePayer($model);

        return redirect()->route('payments.callback', $model);
    }

    private function authorisePayer(Invoice $invoice): Applicant|Student
    {
        $payer = match ($invoice->payable_type) {
            'applicant' => auth('applicant')->user(),
            'student' => auth('student')->user(),
            default => null,
        };

        abort_unless($payer && (int) $payer->getKey() === (int) $invoice->payable_id, 403, 'Sign in as the person this invoice belongs to.');

        return $payer;
    }

    private function portalHome(Invoice $invoice): string
    {
        if ($invoice->payable_type === 'applicant') {
            return route('apply.dashboard');
        }

        return match ($invoice->purpose) {
            'hostel' => route('student.hostel'),
            'verification' => route('student.verifications'),
            default => route('student.fees'),
        };
    }
}
