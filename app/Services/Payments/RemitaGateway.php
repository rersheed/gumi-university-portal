<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use RuntimeException;

/**
 * Placeholder for Remita (RRR) integration, which most Nigerian state universities use.
 * Remita requires merchant credentials and a service type issued to SAGU, plus a SHA-512
 * hash of merchantId + serviceTypeId + orderId + amount + apiKey on each request.
 * Fill this in once the Bursary supplies credentials; the rest of the app needs no changes.
 */
class RemitaGateway implements PaymentGateway
{
    public function __construct(private array $config)
    {
    }

    public function name(): string
    {
        return 'remita';
    }

    public function checkoutUrl(Invoice $invoice, string $email, string $callbackUrl): string
    {
        throw new RuntimeException('Remita payments are not configured yet. Set PAYMENT_GATEWAY=fake for testing.');
    }

    public function verify(Invoice $invoice): ?string
    {
        return null;
    }
}
