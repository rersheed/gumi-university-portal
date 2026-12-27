<?php

namespace App\Services\Payments;

use App\Models\Invoice;

/** PayPro collects regular tuition. Checkout is a redirect once the bursary supplies the URL. */
class PayProGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'paypro';
    }

    public function checkoutUrl(Invoice $invoice, string $email, string $callbackUrl): string
    {
        $base = (string) config('university.gateways.paypro.checkout_url');
        if ($base === '') {
            return '';
        }

        $query = http_build_query([
            'reference' => $invoice->gateway_reference ?: $invoice->reference,
            'amount' => $invoice->next_amount ?: $invoice->balance,
            'email' => $email,
            'callback' => $callbackUrl,
        ]);

        return $base.(str_contains($base, '?') ? '&' : '?').$query;
    }

    public function verify(Invoice $invoice): ?string
    {
        return null;
    }
}
