<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Deferment;
use App\Models\DisciplinaryAction;
use App\Models\SessionRegistration;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The old "Student Status" menu: Deferment management and Disciplinary management. */
class StudentStatusController extends Controller
{
    public function deferments(Request $request): Response
    {
        $status = $request->query('status', 'requested');

        $rows = Deferment::query()
            ->with(['student:id,matric_no,surname,first_name,other_names,programme_id,current_level,status', 'student.programme:id,name,award', 'session:id,name', 'decider:id,staff_no'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Deferment $d) => [
                'id' => $d->id,
                'student' => ['id' => $d->student->id, 'name' => $d->student->full_name, 'matric_no' => $d->student->matric_no,
                    'programme' => $d->student->programme->display_name, 'level' => $d->student->current_level],
                'session' => $d->session->name, 'sessions' => $d->sessions, 'reason' => $d->reason, 'status' => $d->status,
                'source' => $d->source, 'comment' => $d->comment, 'by' => $d->decider?->staff_no, 'created_at' => $d->created_at->format('j M Y'),
            ]);

        return Inertia::render('Staff/Deferments', [
            'deferments' => $rows,
            'status' => $status,
            'counts' => Deferment::query()->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    /** Registry records a deferment directly (e.g. a letter brought to the office). */
    public function storeDeferment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'matric_no' => ['required', 'exists:students,matric_no'],
            'sessions' => ['required', 'integer', 'between:1,2'],
            'reason' => ['required', 'string', 'max:2000'],
        ], ['matric_no.exists' => 'No student has that matric number.']);

        $student = Student::where('matric_no', strtoupper(trim($data['matric_no'])))->firstOrFail();
        $deferment = $student->deferments()->create([
            'session_id' => $this->currentSession()->id, 'sessions' => $data['sessions'], 'reason' => $data['reason'], 'source' => 'staff',
        ]);
        $this->approve($deferment, $request->user('staff')->id, 'Recorded by the Registry');

        return back()->with('success', "Deferment recorded for {$student->matric_no}.");
    }

    public function decideDeferment(Request $request, Deferment $deferment): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected', 'ended'])],
            'comment' => ['nullable', 'string', 'max:255', 'required_if:decision,rejected'],
        ], ['comment.required_if' => 'Give the student a reason.']);

        if ($data['decision'] === 'approved') {
            abort_unless($deferment->status === 'requested', 422, 'Only pending requests can be approved.');
            $this->approve($deferment, $request->user('staff')->id, $data['comment'] ?? null);
        } elseif ($data['decision'] === 'rejected') {
            abort_unless($deferment->status === 'requested', 422, 'Only pending requests can be rejected.');
            $deferment->update(['status' => 'rejected', 'comment' => $data['comment'], 'decided_by' => $request->user('staff')->id, 'decided_at' => now()]);
        } else {
            // Resume studies: the student becomes active again.
            abort_unless($deferment->status === 'approved', 422, 'Only an active deferment can be ended.');
            DB::transaction(function () use ($deferment, $data) {
                $deferment->update(['status' => 'ended', 'comment' => $data['comment'] ?? 'Resumed studies']);
                $deferment->student->update(['status' => 'active']);
            });
        }
        AuditLog::record("deferment.{$data['decision']}", $deferment, $data);

        return back()->with('success', 'Deferment '.($data['decision'] === 'ended' ? 'ended; the student is active again' : $data['decision']).'.');
    }

    private function approve(Deferment $deferment, int $staffId, ?string $comment): void
    {
        DB::transaction(function () use ($deferment, $staffId, $comment) {
            $deferment->update(['status' => 'approved', 'decided_by' => $staffId, 'decided_at' => now(), 'comment' => $comment]);
            $deferment->student->update(['status' => 'deferred']);
            SessionRegistration::query()->where('student_id', $deferment->student_id)->where('session_id', $deferment->session_id)->update(['status' => 'deferred']);
        });
    }

    public function discipline(Request $request): Response
    {
        $rows = DisciplinaryAction::query()
            ->with(['student:id,matric_no,surname,first_name,other_names,programme_id', 'student.programme:id,name,award', 'recorder:id,staff_no'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('search'), fn ($q, $s) => $q->whereHas('student', fn ($w) => $w->where('matric_no', 'like', "%{$s}%")->orWhere('surname', 'like', "%{$s}%")))
            ->latest('starts_on')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (DisciplinaryAction $d) => [
                'id' => $d->id,
                'student' => ['id' => $d->student->id, 'name' => $d->student->full_name, 'matric_no' => $d->student->matric_no, 'programme' => $d->student->programme->display_name],
                'offence' => $d->offence, 'details' => $d->details, 'action' => $d->action, 'action_label' => DisciplinaryAction::ACTIONS[$d->action] ?? $d->action,
                'starts_on' => $d->starts_on?->format('j M Y'), 'ends_on' => $d->ends_on?->format('j M Y'),
                'reference' => $d->reference, 'status' => $d->status, 'by' => $d->recorder?->staff_no,
            ]);

        return Inertia::render('Staff/Discipline', [
            'actions' => $rows,
            'filters' => $request->only(['status', 'search']),
            'types' => DisciplinaryAction::ACTIONS,
        ]);
    }

    public function storeDiscipline(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'matric_no' => ['required', 'exists:students,matric_no'],
            'offence' => ['required', 'string', 'max:150'],
            'details' => ['nullable', 'string', 'max:2000'],
            'action' => ['required', Rule::in(array_keys(DisciplinaryAction::ACTIONS))],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'reference' => ['nullable', 'string', 'max:60'],
        ], ['matric_no.exists' => 'No student has that matric number.']);

        $student = Student::where('matric_no', strtoupper(trim($data['matric_no'])))->firstOrFail();
        $record = DB::transaction(function () use ($student, $data, $request) {
            $record = $student->disciplinaryActions()->create([...collect($data)->except('matric_no')->all(), 'recorded_by' => $request->user('staff')->id]);
            if ($status = $record->studentStatus()) {
                $student->update(['status' => $status]);
            }

            return $record;
        });
        AuditLog::record('discipline.recorded', $record, ['matric_no' => $student->matric_no, 'action' => $data['action']]);

        return back()->with('success', DisciplinaryAction::ACTIONS[$data['action']]." recorded for {$student->matric_no}.");
    }

    public function liftDiscipline(Request $request, DisciplinaryAction $action): RedirectResponse
    {
        abort_unless($action->status === 'active', 422, 'This action has already been lifted.');

        DB::transaction(function () use ($action) {
            $action->update(['status' => 'lifted', 'ends_on' => $action->ends_on ?? now()]);
            $stillBarred = $action->student->disciplinaryActions()->where('status', 'active')->whereIn('action', ['suspension', 'rustication', 'expulsion'])->exists();
            if ($action->studentStatus() && ! $stillBarred) {
                $action->student->update(['status' => 'active']);
            }
        });
        AuditLog::record('discipline.lifted', $action);

        return back()->with('success', 'Disciplinary action lifted.');
    }
}
