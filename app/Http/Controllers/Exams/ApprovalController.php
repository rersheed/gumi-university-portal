<?php

namespace App\Http\Controllers\Exams;

use App\Http\Controllers\Controller;
use App\Models\ScoreSheet;
use App\Models\Staff;
use App\Services\ScoreSheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    use Concerns;

    public function __construct(private ScoreSheetService $sheets)
    {
    }

    public function index(Request $request): Response
    {
        $staff = $request->user('staff');
        $session = $this->sessionFrom($request);
        $depts = $this->departmentScope($staff, []);

        // Default tab: whatever this person is expected to act on.
        $default = match (true) {
            $staff->hasRole('hod') && ! $staff->isAdministrator() => 'submitted',
            $staff->hasRole('dean') && ! $staff->isAdministrator() => 'hod_approved',
            default => 'dean_approved',
        };
        $status = $request->query('status', $default);

        $sheets = ScoreSheet::query()
            ->where('session_id', $session->id)
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($depts !== null, fn ($q) => $q->whereHas('course', fn ($c) => $c->whereIn('department_id', $depts)))
            ->with(['course.department:id,name', 'uploader:id,title,surname,first_name'])
            ->withCount('results')
            ->get()
            ->sortBy('course.code')
            ->values()
            ->map(fn (ScoreSheet $s) => [
                'id' => $s->id,
                'code' => $s->course->code,
                // The sheet's id stands in for a course code another course also uses.
                'key' => is_int($s->course->getRouteKey()) ? $s->id : $s->course->code,
                'title' => $s->course->title,
                'department' => $s->course->department->name,
                'semester' => $s->semester,
                'students' => $s->results_count,
                'lecturer' => $s->uploader ? trim($s->uploader->title.' '.$s->uploader->full_name) : null,
                'status' => $s->status,
                'status_label' => $s->status_label,
                'submitted_at' => $s->submitted_at?->format('j M Y'),
            ]);

        return Inertia::render('Exams/Approvals', [
            'session' => $session->only(['id', 'name']),
            'sheets' => $sheets,
            'status' => $status,
            'labels' => ScoreSheet::STATUS_LABELS,
        ]);
    }

    public function show(Request $request, ScoreSheet $sheet): Response
    {
        $staff = $request->user('staff');
        $sheet->load(['course.department', 'session', 'uploader']);
        abort_unless($this->canView($staff, $sheet->course, $sheet->session), 403);

        $results = $sheet->results()
            ->join('students', 'students.id', '=', 'results.student_id')
            ->orderBy('students.matric_no')
            ->get(['results.*', 'students.matric_no', 'students.surname', 'students.first_name', 'students.other_names']);

        $graded = $results->whereNotNull('grade');
        $distribution = collect(['A', 'B', 'C', 'D', 'E', 'F'])->mapWithKeys(fn ($g) => [$g => $graded->where('grade', $g)->count()]);

        return Inertia::render('Exams/ApprovalShow', [
            'sheet' => [
                'id' => $sheet->id,
                'status' => $sheet->status,
                'status_label' => $sheet->status_label,
                'return_comment' => $sheet->return_comment,
                'lecturer' => $sheet->uploader ? trim($sheet->uploader->title.' '.$sheet->uploader->full_name) : null,
                'submitted_at' => $sheet->submitted_at?->format('j M Y, g:i a'),
            ],
            'course' => $sheet->course->only(['code', 'title', 'units', 'level', 'semester']) + ['department' => $sheet->course->department->name],
            'session' => $sheet->session->name,
            'rows' => $results->map(fn ($r) => [
                'matric_no' => $r->matric_no,
                'name' => trim(mb_strtoupper($r->surname).' '.$r->first_name.' '.$r->other_names),
                'ca' => $r->ca, 'exam' => $r->exam, 'total' => $r->total, 'grade' => $r->grade,
            ]),
            'stats' => [
                'count' => $graded->count(),
                'average' => $graded->count() ? round($graded->avg('total'), 1) : null,
                'highest' => $graded->max('total'),
                'lowest' => $graded->min('total'),
                'pass_rate' => $graded->count() ? round($graded->where('point', '>', 0)->count() / $graded->count() * 100) : null,
                'distribution' => $distribution,
            ],
            'actions' => $this->actionsFor($staff, $sheet),
        ]);
    }

    public function approve(Request $request, ScoreSheet $sheet): RedirectResponse
    {
        $this->authoriseAction($request->user('staff'), $sheet, 'approve');
        $this->sheets->approve($sheet, $request->user('staff'));

        return redirect()->route('exams.approvals')->with('success', "{$sheet->course->code} approved.");
    }

    public function returnSheet(Request $request, ScoreSheet $sheet): RedirectResponse
    {
        $this->authoriseAction($request->user('staff'), $sheet, 'return');
        $data = $request->validate(['comment' => ['required', 'string', 'max:1000']], ['comment.required' => 'Tell the lecturer what needs correcting.']);
        $this->sheets->returnToLecturer($sheet, $request->user('staff'), $data['comment']);

        return redirect()->route('exams.approvals')->with('success', "{$sheet->course->code} returned to the lecturer.");
    }

    public function publish(Request $request, ScoreSheet $sheet): RedirectResponse
    {
        $this->authoriseAction($request->user('staff'), $sheet, 'publish');
        $this->sheets->publish($sheet, $request->user('staff'));

        return redirect()->route('exams.approvals')->with('success', "{$sheet->course->code} published. Students can now see these results and GPAs have been updated.");
    }

    private function actionsFor(Staff $staff, ScoreSheet $sheet): array
    {
        $inScope = $this->canView($staff, $sheet->course, $sheet->session);

        return [
            'approve' => $inScope && (($sheet->status === 'submitted' && $staff->hasRole('hod')) || ($sheet->status === 'hod_approved' && $staff->hasRole('dean'))),
            'publish' => $inScope && $sheet->status === 'dean_approved' && $staff->hasRole('exams_officer'),
            'return' => $inScope && ! in_array($sheet->status, ['draft', 'returned'], true) && $staff->hasAnyRole(['hod', 'dean', 'exams_officer']),
            'approve_label' => $sheet->status === 'submitted' ? 'Approve as Head of Department' : 'Approve as Dean',
        ];
    }

    private function authoriseAction(Staff $staff, ScoreSheet $sheet, string $action): void
    {
        $sheet->loadMissing(['course', 'session']);
        abort_unless($this->actionsFor($staff, $sheet)[$action] ?? false, 403, 'You cannot take this action on this score sheet.');
    }
}
