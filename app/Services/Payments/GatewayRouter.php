<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use App\Models\Student;
use Illuminate\Support\Str;

/**
 * Everything is paid on Paystack, except regular tuition when TUITION_GATEWAY=paypro (PayPro).
 * Part-time and professional tuition always use Paystack.
 */
class GatewayRouter
{
    public function testing(): bool
    {
        return config('university.payment_gateway') === 'fake';
    }

    public function channel(Invoice $invoice): string
    {
        if ($invoice->purpose !== 'school_fees' || $invoice->payable_type !== 'student') {
            return 'paystack';
        }

        $student = $invoice->relationLoaded('payable') && $invoice->payable instanceof Student
            ? $invoice->payable
            : Student::query()->find($invoice->payable_id);

        return $this->forStudent($student);
    }

    public function forStudent(?Student $student): string
    {
        $student?->loadMissing('programme');
        $mode = $student?->programme?->study_mode ?? 'regular';

        if (in_array($mode, ['part_time', 'professional'], true) || $student?->entry_mode === 'CCE') {
            return 'paystack';
        }

        return config('university.tuition_gateway', 'paystack') === 'paypro' ? 'paypro' : 'paystack';
    }

    /**
     * A fresh reference for every checkout attempt, e.g. SAGU261124AB12CD-1-X7Q2 (invoice, instalment, attempt).
     * Paystack refuses a reference it has seen before, so retrying after an abandoned attempt needs a new one.
     */
    public function reference(Invoice $invoice): string
    {
        return $invoice->reference.'-'.($invoice->payments()->count() + 1).'-'.Str::upper(Str::random(4));
    }

    public function driver(Invoice $invoice): PaymentGateway
    {
        return match ($invoice->gateway) {
            'paystack' => app(PaystackGateway::class),
            'paypro' => app(PayProGateway::class),
            default => app(FakeGateway::class),
        };
    }
}
