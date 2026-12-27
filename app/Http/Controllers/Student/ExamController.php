<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CourseAllocation;
use App\Models\CourseEvaluation;
use App\Models\CourseRegistration;
use App\Models\ExamTimetableEntry;
use App\Models\Result;
use App\Models\ResultVerification;
use App\Services\DocumentVerifier;
use App\Services\FeeResolver;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Exam timetable (CBT schedule slip), course evaluation and result verification. */
class ExamController extends Controller
{
    public function timetable(Request $request): Response
    {
        $student = $request->user('student')->load('programme.department.faculty');
        $session = $this->currentSession();
        $semester = in_array($request->integer('semester', $session->current_semester), [1, 2], true) ? $request->integer('semester', $session->current_semester) : 1;

        $courseIds = CourseRegistration::query()->where('student_id', $student->id)->where('session_id', $session->id)->where('semester', $semester)->pluck('course_id');
        $entries = ExamTimetableEntry::query()->where('session_id', $session->id)->whereIn('course_id', $courseIds)->with('course:id,code,title,units')
            ->orderBy('exam_date')->orderBy('starts_at')->get();
        $unscheduled = $courseIds->diff($entries->pluck('course_id'))->count();

        return Inertia::render('Student/Timetable', [
            'print' => $request->boolean('print'),
            'session' => $session->name,
            'semester' => $semester,
            'student' => [
                'name' => $student->full_name, 'matric_no' => $student->matric_no, 'programme' => $student->programme->display_name,
                'level' => $student->current_level, 'department' => $student->programme->department->name,
                'photo_url' => $student->photo_path ? route('files.show', ['student-photo', $student->id]) : null,
            ],
            'entries' => $entries->map(fn ($e) => [
                'code' => $e->course->code, 'title' => $e->course->title, 'date' => $e->exam_date->format('D j M Y'),
                'time' => substr($e->starts_at, 0, 5).'–'.substr($e->ends_at, 0, 5), 'venue' => $e->venue, 'mode' => $e->mode,
            ]),
            'unscheduled' => $unscheduled,
            'verifyUrl' => DocumentVerifier::url('schedule', $student->id.'-'.$session->id),
        ]);
    }

    public function evaluations(Request $request): Response
    {
        $student = $request->user('student');
        $session = $this->currentSession();

        $regs = CourseRegistration::query()->where('student_id', $student->id)->where('session_id', $session->id)
            ->with('course:id,code,title')->get();
        $done = CourseEvaluation::query()->whereIn('course_registration_id', $regs->pluck('id'))->pluck('course_registration_id');
        $lecturers = CourseAllocation::query()->where('session_id', $session->id)->whereIn('course_id', $regs->pluck('course_id'))
            ->with('staff:id,title,surname,first_name,other_names')->get()->groupBy('course_id');

        return Inertia::render('Student/Evaluations', [
            'session' => $session->name,
            'questions' => CourseEvaluation::QUESTIONS,
            'courses' => $regs->sortBy('course.code')->values()->map(fn ($r) => [
                'registration_id' => $r->id,
                'code' => $r->course->code,
                'title' => $r->course->title,
                'semester' => $r->semester,
                'lecturers' => ($lecturers[$r->course_id] ?? collect())->map(fn ($a) => trim($a->staff->title.' '.$a->staff->full_name))->values(),
                'done' => $done->contains($r->id),
            ]),
        ]);
    }

    public function evaluate(Request $request, CourseRegistration $registration): RedirectResponse
    {
        abort_unless((int) $registration->student_id === (int) $request->user('student')->id, 403);
        abort_if(CourseEvaluation::query()->where('course_registration_id', $registration->id)->exists(), 422, 'You have already evaluated this course.');

        $rules = collect(CourseEvaluation::QUESTIONS)->mapWithKeys(fn ($q, $k) => ["ratings.{$k}" => ['required', 'integer', 'between:1,5']])->all();
        $data = $request->validate($rules + ['comment' => ['nullable', 'string', 'max:1000']], [
            'ratings.*.required' => 'Answer every question.',
        ]);

        CourseEvaluation::create([
            'course_registration_id' => $registration->id,
            'course_id' => $registration->course_id,
            'session_id' => $registration->session_id,
            'ratings' => $data['ratings'],
            'comment' => $data['comment'] ?? null,
        ]);

        return back()->with('success', 'Thank you. Your evaluation was recorded anonymously.');
    }

    public function verifications(Request $request): Response
    {
        $student = $request->user('student');

        $requests = ResultVerification::query()->where('student_id', $student->id)
            ->with(['result.course:id,code,title', 'result.session:id,name', 'invoice:id,reference,status,amount'])->latest()->get();

        $published = Result::query()->where('student_id', $student->id)
            ->whereHas('scoreSheet', fn ($q) => $q->where('status', 'published'))
            ->with(['course:id,code,title', 'session:id,name'])
            ->get()
            ->sortByDesc(fn ($r) => $r->session->name.$r->semester)
            ->values();

        return Inertia::render('Student/Verifications', [
            'requests' => $requests->map(fn ($v) => [
                'id' => $v->id,
                'course' => $v->result->course->code.' '.$v->result->course->title,
                'session' => $v->result->session->name,
                'status' => $v->status,
                'status_label' => ResultVerification::STATUSES[$v->status] ?? $v->status,
                'old_total' => $v->old_total,
                'new_total' => $v->new_total,
                'response' => $v->response,
                'invoice' => $v->invoice?->only(['reference', 'status', 'amount']),
                'created_at' => $v->created_at->format('j M Y'),
            ]),
            'results' => $published->map(fn ($r) => [
                'id' => $r->id, 'label' => "{$r->course->code} {$r->course->title} ({$r->session->name}, ".($r->semester == 1 ? 'first' : 'second')." semester) — {$r->total} {$r->grade}",
            ]),
        ]);
    }

    public function requestVerification(Request $request, FeeResolver $fees, InvoiceService $invoices): RedirectResponse
    {
        $student = $request->user('student');
        $data = $request->validate([
            'result_id' => ['required', Rule::exists('results', 'id')->where('student_id', $student->id)],
            'reason' => ['required', 'string', 'max:1000'],
        ], ['reason.required' => 'Explain why you think the score should be checked.']);

        $result = Result::with('scoreSheet')->findOrFail($data['result_id']);
        abort_unless($result->scoreSheet?->status === 'published', 422, 'Only published results can be verified.');

        $open = ResultVerification::query()->where('result_id', $result->id)->whereIn('status', ['awaiting_payment', 'pending'])->exists();
        if ($open) {
            return back()->with('error', 'You already have an open request for this course.');
        }

        $session = $this->currentSession();
        $items = $fees->forStudent($student, $session, 'verification');

        $verification = ResultVerification::create([
            'student_id' => $student->id,
            'result_id' => $result->id,
            'reason' => $data['reason'],
            'old_total' => $result->total,
            'status' => $items->isEmpty() ? 'pending' : 'awaiting_payment',
        ]);
        AuditLog::record('result.verification_requested', $verification);

        if ($items->isEmpty()) {
            return back()->with('success', 'Request sent to the Examinations office.');
        }

        $invoice = $invoices->findOrCreate($student, 'verification', $session, $items, unique: false);
        $verification->update(['invoice_id' => $invoice->id]);

        return redirect()->route('payments.checkout', $invoice);
    }
}
