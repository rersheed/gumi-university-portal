<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaystackGateway implements PaymentGateway
{
    public function __construct(private string $secretKey)
    {
    }

    public function name(): string
    {
        return 'paystack';
    }

    /** The reference stored for this checkout attempt (unique per attempt, see GatewayRouter::reference). */
    private function txReference(Invoice $invoice): string
    {
        return $invoice->gateway_reference ?: app(GatewayRouter::class)->reference($invoice);
    }

    private function dueKobo(Invoice $invoice): int
    {
        return (int) round(($invoice->next_amount ?: $invoice->balance) * 100);
    }

    /** Short network or TLS drops are retried; if Paystack still cannot be reached, GatewayUnavailableException is thrown. */
    private function request(callable $send): Response
    {
        try {
            return $send(Http::withToken($this->secretKey)->acceptJson()->connectTimeout(10)->timeout(30)
                ->retry(3, 800, fn ($e) => $e instanceof ConnectionException, throw: false));
        } catch (ConnectionException $e) {
            throw new GatewayUnavailableException('Paystack could not be reached', previous: $e);
        }
    }

    public function checkoutUrl(Invoice $invoice, string $email, string $callbackUrl): string
    {
        $response = $this->request(fn (PendingRequest $http) => $http->post('https://api.paystack.co/transaction/initialize', [
            'email' => $email,
            'amount' => $this->dueKobo($invoice), // kobo
            'reference' => $this->txReference($invoice),
            'callback_url' => $callbackUrl,
            'metadata' => ['purpose' => $invoice->purpose],
        ]));

        if (! $response->successful() || ! $response->json('status')) {
            throw new RuntimeException('Could not start payment: '.($response->json('message') ?? 'gateway unavailable'));
        }

        return $response->json('data.authorization_url');
    }

    /**
     * What Paystack says about a checkout attempt: the transaction id and the amount actually paid (naira),
     * or null if it was not paid. The amount comes from Paystack, not from what the invoice expects now,
     * so a payment is recorded correctly even if the payer has since switched between instalment and full payment.
     *
     * @return array{id: string, amount: float}|null
     */
    public function lookup(Invoice $invoice, ?string $reference = null): ?array
    {
        $reference ??= $this->txReference($invoice);
        $response = $this->request(fn (PendingRequest $http) => $http->get('https://api.paystack.co/transaction/verify/'.urlencode($reference)));

        if (! $response->successful() || $response->json('data.status') !== 'success' || $response->json('data.currency', 'NGN') !== 'NGN') {
            return null;
        }

        return ['id' => (string) $response->json('data.id'), 'amount' => round(((int) $response->json('data.amount')) / 100, 2)];
    }

    public function verify(Invoice $invoice): ?string
    {
        $paid = $this->lookup($invoice);

        return $paid && $paid['amount'] * 100 >= $this->dueKobo($invoice) ? $paid['id'] : null;
    }
}
