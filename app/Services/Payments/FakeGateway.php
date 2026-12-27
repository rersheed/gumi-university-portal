<?php

namespace App\Services\Payments;

use App\Models\Invoice;

/**
 * Local-testing gateway. Sends the payer to a built-in page with an "Approve payment" button.
 * Never enable on a live server: it lets anyone mark their own invoice as paid.
 */
class FakeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function checkoutUrl(Invoice $invoice, string $email, string $callbackUrl): string
    {
        return route('payments.fake', ['invoice' => $invoice->reference, 'return' => $callbackUrl]);
    }

    public function verify(Invoice $invoice): ?string
    {
        return 'FAKE-'.$invoice->reference;
    }
}
