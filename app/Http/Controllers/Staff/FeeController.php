<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\InvoicePayment;
use App\Models\Student;
use App\Services\FeeResolver;
use App\Services\InvoiceService;
use Throwable;
use App\Models\Faculty;
use App\Models\FeeItem;
use App\Models\FeeSchedule;
use App\Models\Invoice;
use App\Models\Programme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FeeController extends Controller
{
    public function index(): Response
    {
        $session = $this->currentSession();

        return Inertia::render('Staff/Fees', [
            'session' => $session->only(['id', 'name']),
            'items' => FeeItem::query()->orderBy('purpose')->orderBy('name')->get(),
            'sessions' => AcademicSession::query()->where('id', '!=', $session->id)->orderByDesc('name')->get(['id', 'name']),
            'schedules' => FeeSchedule::query()
                ->where('session_id', $session->id)
                ->with(['feeItem:id,name,purpose', 'faculty:id,name', 'programme:id,name,award'])
                ->orderBy('fee_item_id')
                ->get(),
            'faculties' => Faculty::query()->orderBy('name')->get(['id', 'name']),
            'programmes' => Programme::query()->orderBy('name')->get(['id', 'name', 'award']),
        ]);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:10', 'unique:fee_items,code'],
            'purpose' => ['required', Rule::in(['application', 'acceptance', 'school_fees', 'verification'])],
        ]);

        FeeItem::create([...$data, 'code' => strtoupper($data['code'])]);

        return back()->with('success', 'Fee item added.');
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fee_item_id' => ['required', 'exists:fee_items,id'],
            'level_type' => ['nullable', Rule::in(['UG', 'PG'])],
            'faculty_id' => ['nullable', 'exists:faculties,id'],
            'programme_id' => ['nullable', 'exists:programmes,id'],
            'level' => ['nullable', 'integer', Rule::in(config('university.levels'))],
            'residency' => ['nullable', Rule::in(['indigene', 'non_indigene', 'foreign'])],
            'student_type' => ['nullable', Rule::in(['new', 'returning'])],
            'amount' => ['required', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $schedule = FeeSchedule::create([...$data, 'session_id' => $this->currentSession()->id]);
        AuditLog::record('fees.schedule.created', $schedule, $data);

        return back()->with('success', 'Fee rule added.');
    }

    public function updateSchedule(Request $request, FeeSchedule $schedule): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0', 'max:10000000'], 'is_active' => ['boolean']]);
        $before = $schedule->amount;
        $schedule->update($data);
        AuditLog::record('fees.schedule.updated', $schedule, ['before' => $before, 'after' => $schedule->amount]);

        return back()->with('success', 'Fee rule updated. Invoices already generated keep their amounts.');
    }

    /** "Manage Session Fees": start a new session's fees from an earlier one. */
    public function copySchedules(Request $request): RedirectResponse
    {
        $current = $this->currentSession();
        $data = $request->validate([
            'from_session_id' => ['required', 'exists:academic_sessions,id', Rule::notIn([$current->id])],
            'increase_percent' => ['nullable', 'numeric', 'between:-50,200'],
        ]);
        $factor = 1 + (($data['increase_percent'] ?? 0) / 100);
        $copied = 0;

        foreach (FeeSchedule::where('session_id', $data['from_session_id'])->get() as $rule) {
            $keys = $rule->only(['fee_item_id', 'level_type', 'faculty_id', 'programme_id', 'level', 'residency', 'student_type']);
            $exists = FeeSchedule::query()->where('session_id', $current->id)->where(function ($q) use ($keys) {
                foreach ($keys as $k => $v) {
                    $v === null ? $q->whereNull($k) : $q->where($k, $v);
                }
            })->exists();
            if (! $exists) {
                FeeSchedule::create([...$keys, 'session_id' => $current->id, 'amount' => round($rule->amount * $factor, -1), 'is_active' => $rule->is_active]);
                $copied++;
            }
        }
        AuditLog::record('fees.schedule.copied', null, $data + ['copied' => $copied]);

        return back()->with('success', "Copied {$copied} fee rules into {$current->name}. Rules that already existed were left alone.");
    }

    public function destroySchedule(FeeSchedule $schedule): RedirectResponse
    {
        AuditLog::record('fees.schedule.deleted', null, $schedule->toArray());
        $schedule->delete();

        return back()->with('success', 'Fee rule removed. Invoices already generated keep their amounts.');
    }

    public function payments(Request $request): Response
    {
        $session = $this->currentSession();

        $unitIds = $request->user('staff')->paymentUnitIds();

        $query = Invoice::query()
            ->where('session_id', $request->integer('session', $session->id))
            ->with(['payable', 'payments.recorder:id,staff_no'])
            ->when($unitIds !== null, fn ($q) => $q->whereHasMorph(
                'payable',
                [\App\Models\Applicant::class],
                fn ($p) => $p->whereIn('admission_school_id', $unitIds),
            ))
            ->when($request->query('purpose'), fn ($q, $p) => $q->where('purpose', $p))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('search'), function ($q, $s) {
                $q->where(fn ($w) => $w->where('reference', 'like', "%{$s}%")
                    ->orWhereHasMorph('payable', [Student::class], fn ($p) => $p->where('matric_no', 'like', "%{$s}%")->orWhere('surname', 'like', "%{$s}%"))
                    ->orWhereHasMorph('payable', [\App\Models\Applicant::class], fn ($p) => $p->where('application_no', 'like', "%{$s}%")->orWhere('surname', 'like', "%{$s}%")));
            })
            ->latest();

        $totals = (clone $query)->reorder()->where('amount_paid', '>', 0)
            ->selectRaw('purpose, count(*) as n, sum(amount_paid) as total')
            ->groupBy('purpose')->get();

        return Inertia::render('Staff/Payments', [
            'invoices' => $query->paginate(30)->withQueryString()->through(fn (Invoice $i) => [
                'id' => $i->id,
                'amount_paid' => $i->amount_paid,
                'balance' => $i->balance,
                'raw_status' => $i->status,
                'note' => $i->note,
                'payments' => $i->payments->map(fn ($p) => [
                    'amount' => $p->amount, 'kind' => $p->kind, 'channel' => $p->channel, 'reference' => $p->reference,
                    'note' => $p->note, 'date' => $p->paid_at->format('j M Y'), 'by' => $p->recorder?->staff_no,
                ]),
                'reference' => $i->reference,
                'payer' => $i->payable?->full_name,
                'identifier' => $i->payable?->matric_no ?? $i->payable?->application_no,
                'purpose' => $i->purpose_label,
                'amount' => $i->amount,
                'status' => $i->status,
                'gateway' => $i->gateway,
                'paid_at' => $i->paid_at?->format('j M Y, g:i a'),
            ]),
            'totals' => $totals->map(fn ($t) => ['purpose' => Invoice::PURPOSES[$t->purpose] ?? $t->purpose, 'count' => (int) $t->n, 'total' => (float) $t->total]),
            'filters' => $request->only(['purpose', 'status', 'search']),
            'session' => $session->name,
            'purposes' => Invoice::PURPOSES,
            'sessions' => AcademicSession::query()->orderByDesc('name')->get(['id', 'name']),
        ]);
    }

    /** "Commit Payment Transactions" and "Commit PG Part Payment": money paid at the bank or by Remita outside the portal. */
    public function recordPayment(Request $request, Invoice $invoice, InvoiceService $invoices): RedirectResponse
    {
        $this->assertOwnPayment($request, $invoice);
        $data = $request->validate([
            'kind' => ['required', Rule::in(['payment', 'waiver'])],
            'amount' => ['required', 'numeric', 'min:1'],
            'channel' => ['required_if:kind,payment', 'nullable', Rule::in(['bank', 'remita', 'pos', 'transfer', 'other'])],
            'reference' => ['required_if:kind,payment', 'nullable', 'string', 'max:80'],
            'paid_at' => ['nullable', 'date', 'before_or_equal:now'],
            'note' => ['required_if:kind,waiver', 'nullable', 'string', 'max:255'],
        ], [
            'reference.required_if' => 'Enter the teller, RRR or transfer reference.',
            'note.required_if' => 'Record who approved the waiver and why.',
        ]);

        // A payment reference can only be committed once, so the same teller is never counted twice.
        if ($data['kind'] === 'payment' && InvoicePayment::query()->where('reference', $data['reference'])->exists()) {
            return back()->withErrors(['reference' => 'That reference has already been committed.']);
        }

        try {
            $invoices->recordPayment(
                $invoice, (float) $data['amount'], $data['kind'] === 'waiver' ? 'waiver' : $data['channel'], $data['reference'] ?? null,
                $data['kind'], $request->user('staff'), $data['note'] ?? null, $data['paid_at'] ?? null,
            );
        } catch (Throwable $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('success', ($data['kind'] === 'waiver' ? 'Waiver' : 'Payment').' of ₦'.number_format($data['amount'], 2)." recorded on {$invoice->reference}.");
    }

    public function cancelInvoice(Request $request, Invoice $invoice, InvoiceService $invoices): RedirectResponse
    {
        $this->assertOwnPayment($request, $invoice);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        try {
            $invoices->cancel($invoice, $request->user('staff'), $data['reason']);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Invoice {$invoice->reference} cancelled.");
    }

    /** Raise an invoice for a student from the fee rules, e.g. before committing a bank payment or a waiver. */
    public function createInvoice(Request $request, FeeResolver $fees, InvoiceService $invoices): RedirectResponse
    {
        $data = $request->validate([
            'matric_no' => ['required', 'exists:students,matric_no'],
            'session_id' => ['required', 'exists:academic_sessions,id'],
            'purpose' => ['required', Rule::in(['school_fees', 'verification'])],
        ], ['matric_no.exists' => 'No student has that matric number.']);

        $student = Student::where('matric_no', strtoupper(trim($data['matric_no'])))->firstOrFail();
        $session = AcademicSession::findOrFail($data['session_id']);

        try {
            $invoice = $invoices->findOrCreate($student, $data['purpose'], $session, $fees->forStudent($student, $session, $data['purpose']));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.payments', ['search' => $invoice->reference, 'session' => $session->id])
            ->with('success', "Invoice {$invoice->reference} for {$student->matric_no}: ₦".number_format($invoice->amount, 2).'.');
    }

    /** A college or school bursary officer can only touch payments for that unit and the units under it. */
    private function assertOwnPayment(Request $request, Invoice $invoice): void
    {
        $unitIds = $request->user('staff')->paymentUnitIds();
        if ($unitIds === null) {
            return;
        }

        $invoice->loadMissing('payable');
        $schoolId = $invoice->payable_type === 'applicant' ? $invoice->payable?->admission_school_id : null;
        abort_unless($schoolId && in_array($schoolId, $unitIds, true), 403, 'This payment belongs to another unit.');
    }
}
