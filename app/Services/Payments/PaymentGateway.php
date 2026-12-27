<?php

namespace App\Services\Payments;

use App\Models\Invoice;

interface PaymentGateway
{
    public function name(): string;

    /** Returns the URL the payer should be sent to. */
    public function checkoutUrl(Invoice $invoice, string $email, string $callbackUrl): string;

    /** Confirms with the gateway that the invoice has been paid. Returns the gateway's reference, or null. */
    public function verify(Invoice $invoice): ?string;
}
