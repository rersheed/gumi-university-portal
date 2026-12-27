<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\FeeResolver;
use App\Services\InvoiceService;
use App\Services\Payments\GatewayRouter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class FeeController extends Controller
{
    public function index(Request $request, FeeResolver $fees, GatewayRouter $gateways): Response
    {
        $student = $request->user('student')->load('programme');
        $session = $this->currentSession();
        $invoice = $student->schoolFeesInvoice($session);
        $paid = $invoice?->status === 'paid';

        $plan = $invoice ? InvoiceService::installmentPlan($invoice) : (config("university.part_payment.{$student->programme->level_type}") ?: [1.0]);
        $breakdown = $paid ? collect() : ($invoice && $invoice->amount_paid > 0 ? $invoice->items->map->only(['fee_item_id', 'description', 'amount']) : $fees->forStudent($student, $session));
        $total = $invoice && $invoice->amount_paid > 0 ? $invoice->amount : $breakdown->sum('amount');

        return Inertia::render('Student/Fees', [
            'session' => $session->name,
            'paid' => $paid,
            'canPay' => $student->status === 'active' || $student->hasOverride($session, 'fees'),
            'breakdown' => $breakdown->values(),
            'summary' => [
                'total' => $total,
                'paid' => $invoice?->amount_paid ?? 0,
                'balance' => $invoice ? $invoice->balance : $total,
                'status' => $invoice?->status ?? 'pending',
                'reference' => $invoice?->reference,
            ],
            // PG students can pay per semester, as in the old portal's "Semester Fees".
            'payWith' => $gateways->forStudent($student),
            'testing' => $gateways->testing(),
            'installments' => count($plan) > 1 ? collect($plan)->map(fn ($f, $i) => [
                'label' => $i === 0 ? 'First semester' : 'Second semester',
                'amount' => round($total * $f, 2),
            ]) : [],
            'invoices' => $student->invoices()->with(['session:id,name', 'payments'])->latest()->get()->map(fn ($i) => [
                'reference' => $i->reference,
                'purpose' => $i->purpose_label,
                'session' => $i->session->name,
                'amount' => $i->amount,
                'amount_paid' => $i->amount_paid,
                'status' => $i->status,
                'paid_at' => $i->paid_at?->format('j M Y'),
                'payments' => $i->payments->map(fn ($p) => [
                    'amount' => $p->amount, 'kind' => $p->kind, 'channel' => $p->channel, 'date' => $p->paid_at->format('j M Y'),
                ]),
            ]),
        ]);
    }

    public function pay(Request $request, FeeResolver $fees, InvoiceService $invoices): RedirectResponse
    {
        $student = $request->user('student')->load('programme');
        $session = $this->currentSession();
        abort_unless(
            $student->status === 'active' || $student->hasOverride($session, 'fees'),
            403,
            'Only active students can pay school fees. Contact the Registry.'
        );

        $data = $request->validate(['plan' => ['nullable', 'in:full,installment']]);

        try {
            $invoice = $invoices->findOrCreate($student, 'school_fees', $session, $fees->forStudent($student, $session));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $amount = ($data['plan'] ?? 'full') === 'installment' ? InvoiceService::nextInstallment($invoice) : $invoice->balance;
        $invoice->update(['next_amount' => $amount]);

        return redirect()->route('payments.checkout', $invoice);
    }
}
