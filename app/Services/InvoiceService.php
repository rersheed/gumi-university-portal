<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\HostelAllocation;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\ResultVerification;
use App\Models\SessionRegistration;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Invoices can be paid in one go or in parts (PG semester fees), online through the gateway,
 * at the bank (committed by the Bursary), or reduced by a waiver. Every payment is a row in
 * invoice_payments; the invoice keeps the running total in amount_paid.
 */
class InvoiceService
{
    /**
     * Returns the existing open invoice for this purpose and session, or creates one.
     * Amounts are refreshed on an untouched invoice in case the fee schedule changed.
     */
    public function findOrCreate(Model $payable, string $purpose, AcademicSession $session, Collection $items, bool $unique = true): Invoice
    {
        if ($items->isEmpty()) {
            throw new RuntimeException('No fees have been set for you yet. Please check back or contact the Bursary.');
        }

        return DB::transaction(function () use ($payable, $purpose, $session, $items, $unique) {
            $existing = $unique ? Invoice::query()
                ->where('payable_type', $payable->getMorphClass())
                ->where('payable_id', $payable->getKey())
                ->where('purpose', $purpose)
                ->where('session_id', $session->id)
                ->whereIn('status', ['pending', 'part_paid', 'paid'])
                ->lockForUpdate()
                ->first() : null;

            // Once money has been received the amount is fixed; only the Bursary can change it.
            if ($existing && $existing->amount_paid > 0) {
                return $existing->load('items');
            }

            $invoice = $existing ?? new Invoice([
                'reference' => $this->newReference(),
                'purpose' => $purpose,
                'session_id' => $session->id,
                'status' => 'pending',
            ]);
            $invoice->payable()->associate($payable);
            $invoice->amount = $items->sum('amount');
            $invoice->save();

            $invoice->items()->delete();
            $invoice->items()->createMany($items->map(fn ($i) => array_intersect_key($i, array_flip(['fee_item_id', 'description', 'amount'])))->all());

            return $invoice->load('items');
        });
    }

    /** Fractions of an invoice payable in instalments, by level of study. UG pays in full. */
    public static function installmentPlan(Invoice $invoice): array
    {
        if ($invoice->purpose !== 'school_fees' || ! $invoice->payable instanceof Student) {
            return [1.0];
        }
        $type = $invoice->payable->programme?->level_type ?? 'UG';

        return config("university.part_payment.{$type}") ?: [1.0];
    }

    /** Cumulative amount that must have been paid to clear instalment $n (1-based). */
    public static function installmentAmount(Invoice $invoice, int $n): float
    {
        $plan = self::installmentPlan($invoice);
        $fraction = array_sum(array_slice($plan, 0, max(1, min($n, count($plan)))));

        return round($invoice->amount * $fraction, 2);
    }

    /** What the payer should pay next: the next instalment, or the balance. */
    public static function nextInstallment(Invoice $invoice): float
    {
        foreach (array_keys(self::installmentPlan($invoice)) as $i) {
            $target = self::installmentAmount($invoice, $i + 1);
            if ($invoice->amount_paid + 0.001 < $target) {
                return round($target - $invoice->amount_paid, 2);
            }
        }

        return $invoice->balance;
    }

    /** Records money received (or waived) against an invoice and applies its effects. */
    public function recordPayment(
        Invoice $invoice,
        float $amount,
        string $channel,
        ?string $reference = null,
        string $kind = 'payment',
        ?Staff $by = null,
        ?string $note = null,
        $paidAt = null,
    ): Invoice {
        if ($amount <= 0) {
            throw new RuntimeException('Enter an amount greater than zero.');
        }
        if ($invoice->status === 'cancelled') {
            throw new RuntimeException('This invoice was cancelled.');
        }
        if ($amount > $invoice->balance + 0.001) {
            throw new RuntimeException('That is more than the outstanding balance of ₦'.number_format($invoice->balance, 2).'.');
        }

        DB::transaction(function () use ($invoice, $amount, $channel, $reference, $kind, $by, $note, $paidAt) {
            InvoicePayment::create([
                'invoice_id' => $invoice->id,
                'kind' => $kind,
                'amount' => $amount,
                'channel' => $channel,
                'reference' => $reference,
                'note' => $note,
                'recorded_by' => $by?->id,
                'paid_at' => $paidAt ?? now(),
            ]);

            $paid = round($invoice->amount_paid + $amount, 2);
            $invoice->update([
                'amount_paid' => $paid,
                'next_amount' => null,
                'status' => $paid + 0.001 >= $invoice->amount ? 'paid' : 'part_paid',
                'gateway' => $channel,
                'gateway_reference' => $reference ?? $invoice->gateway_reference,
                'paid_at' => $paidAt ?? now(),
            ]);

            $this->applyEffects($invoice->refresh());

            AuditLog::record($kind === 'waiver' ? 'invoice.waiver' : 'invoice.payment', $invoice, [
                'amount' => $amount, 'channel' => $channel, 'reference' => $reference, 'note' => $note,
            ]);
        });

        $invoice->refresh();
        if ($kind === 'payment') {
            app(Notifier::class)->paymentReceived($invoice->loadMissing(['payable', 'session']), $amount);
        }

        return $invoice;
    }

    /** Pays whatever is due on the checkout in progress (or the full balance). Used by gateway callbacks. */
    public function markPaid(Invoice $invoice, string $gateway, ?string $gatewayReference = null): Invoice
    {
        if ($invoice->status === 'paid') {
            return $invoice;
        }

        return $this->recordPayment($invoice, $invoice->next_amount ?: $invoice->balance, $gateway, $gatewayReference);
    }

    public function cancel(Invoice $invoice, Staff $by, string $reason): void
    {
        if ($invoice->amount_paid > 0) {
            throw new RuntimeException('Money has been received on this invoice, so it cannot be cancelled.');
        }
        $invoice->update(['status' => 'cancelled', 'note' => $reason]);
        AuditLog::record('invoice.cancelled', $invoice, ['reason' => $reason, 'by' => $by->staff_no]);
    }

    private function applyEffects(Invoice $invoice): void
    {
        $payer = $invoice->payable;

        // Any school-fees payment that clears at least the first instalment activates the session.
        if ($invoice->purpose === 'school_fees' && $payer instanceof Student
            && $invoice->amount_paid + 0.001 >= self::installmentAmount($invoice, 1)) {
            SessionRegistration::query()->updateOrCreate(
                ['student_id' => $payer->id, 'session_id' => $invoice->session_id],
                ['level' => $payer->current_level, 'status' => 'active']
            );
            // A newly admitted student receives the matric number only once school fees are paid.
            app(MatricNumberGenerator::class)->issueFor($payer);
        }

        if ($invoice->status !== 'paid') {
            return;
        }

        if ($invoice->purpose === 'hostel') {
            HostelAllocation::query()->where('invoice_id', $invoice->id)->update(['status' => 'confirmed', 'expires_at' => null]);
        }
        if ($invoice->purpose === 'verification') {
            ResultVerification::query()->where('invoice_id', $invoice->id)->where('status', 'awaiting_payment')->update(['status' => 'pending']);
        }
    }

    private function newReference(): string
    {
        do {
            $ref = 'SAGU'.now()->format('ymd').strtoupper(Str::random(6));
        } while (Invoice::query()->where('reference', $ref)->exists());

        return $ref;
    }
}
