<?php

namespace App\Http\Controllers\Exams;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ResultVerification;
use App\Services\GradingService;
use App\Services\ResultComputationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/** Students' "Exams Verification Form" requests: the Examinations office re-checks a score. */
class VerificationController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status', 'pending');

        $rows = ResultVerification::query()
            ->with(['student:id,matric_no,surname,first_name,other_names', 'result.course:id,code,title', 'result.session:id,name', 'handler:id,staff_no'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ResultVerification $v) => [
                'id' => $v->id,
                'student' => $v->student->full_name.' ('.$v->student->matric_no.')',
                'course' => $v->result->course->code.' '.$v->result->course->title,
                'session' => $v->result->session->name.', semester '.$v->result->semester,
                'ca' => $v->result->ca, 'exam' => $v->result->exam, 'total' => $v->result->total, 'grade' => $v->result->grade,
                'reason' => $v->reason, 'status' => $v->status, 'status_label' => ResultVerification::STATUSES[$v->status],
                'response' => $v->response, 'old_total' => $v->old_total, 'new_total' => $v->new_total,
                'by' => $v->handler?->staff_no, 'created_at' => $v->created_at->format('j M Y'),
            ]);

        return Inertia::render('Exams/Verifications', [
            'requests' => $rows,
            'status' => $status,
            'counts' => ResultVerification::query()->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'limits' => ['ca' => config('university.results.ca_max'), 'exam' => config('university.results.exam_max')],
        ]);
    }

    public function decide(Request $request, ResultVerification $verification, GradingService $grading, ResultComputationService $computation): RedirectResponse
    {
        abort_unless($verification->status === 'pending', 422, 'This request is not waiting for a decision.');

        $data = $request->validate([
            'decision' => ['required', Rule::in(['upheld', 'corrected'])],
            'ca' => ['required_if:decision,corrected', 'nullable', 'numeric'],
            'exam' => ['required_if:decision,corrected', 'nullable', 'numeric'],
            'response' => ['required', 'string', 'max:1000'],
        ], ['response.required' => 'Tell the student what was found.']);

        DB::transaction(function () use ($verification, $data, $grading, $computation, $request) {
            $result = $verification->result;

            if ($data['decision'] === 'corrected') {
                try {
                    $total = $grading->total((float) $data['ca'], (float) $data['exam']);
                } catch (InvalidArgumentException $e) {
                    abort(422, $e->getMessage());
                }
                $g = $grading->grade($total);
                $before = $result->only(['ca', 'exam', 'total', 'grade']);
                $result->update(['ca' => $data['ca'], 'exam' => $data['exam'], 'total' => $total, 'grade' => $g['grade'], 'point' => $g['point']]);
                AuditLog::record('result.corrected', $result, ['before' => $before, 'after' => $result->only(['ca', 'exam', 'total', 'grade']), 'verification' => $verification->id]);
                $computation->recomputeForStudent($verification->student);
            }

            $verification->update([
                'status' => $data['decision'],
                'new_total' => $result->fresh()->total,
                'response' => $data['response'],
                'handled_by' => $request->user('staff')->id,
                'handled_at' => now(),
            ]);
        });

        return back()->with('success', $data['decision'] === 'corrected' ? 'Score corrected and GPA recalculated.' : 'Score confirmed. The student has been told.');
    }
}
