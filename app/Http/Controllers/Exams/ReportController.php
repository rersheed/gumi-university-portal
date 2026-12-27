<?php

namespace App\Http\Controllers\Exams;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\ResultController;
use App\Models\AcademicSession;
use App\Models\CourseRegistration;
use App\Models\Programme;
use App\Models\Result;
use App\Models\SemesterResult;
use App\Models\Student;
use App\Services\GpaCalculator;
use App\Services\GradingService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    use Concerns;

    /**
     * Broadsheet: every student in a programme/level for a semester, every course they took,
     * with GPA and CGPA. Includes results not yet published (marked) so Boards can review before Senate.
     */
    public function broadsheet(Request $request, GpaCalculator $gpa): Response
    {
        $staff = $request->user('staff');
        $depts = $this->departmentScope($staff, []);
        $programmes = Programme::query()->when($depts !== null, fn ($q) => $q->whereIn('department_id', $depts))->orderBy('name')->get(['id', 'name', 'code', 'award', 'department_id']);
        $session = $this->sessionFrom($request);

        $token = (string) $request->query('programme');
        $programme = $token === '' ? null : (
            ctype_digit($token) ? $programmes->firstWhere('id', (int) $token) : $programmes->firstWhere('code', $token)
        );
        $programme ??= $programmes->first();
        $level = $request->integer('level', 100);
        $semester = in_array($request->integer('semester', 1), [1, 2], true) ? $request->integer('semester', 1) : 1;

        $data = ['students' => [], 'courses' => []];

        if ($programme) {
            $regs = CourseRegistration::query()
                ->where('session_id', $session->id)
                ->where('semester', $semester)
                ->where('level', $level)
                ->whereHas('student', fn ($q) => $q->where('programme_id', $programme->id))
                ->with(['student:id,matric_no,surname,first_name,other_names', 'course:id,code,units', 'result.scoreSheet:id,status'])
                ->get();

            $courses = $regs->pluck('course')->unique('id')->sortBy('code')->values();

            // Cumulative totals from before this semester, to add this semester on top.
            $priorBySession = AcademicSession::query()->where('name', '<', $session->name)->pluck('id');
            $prior = SemesterResult::query()
                ->whereIn('student_id', $regs->pluck('student_id')->unique())
                ->where(fn ($q) => $q->whereIn('session_id', $priorBySession)->orWhere(fn ($w) => $w->where('session_id', $session->id)->where('semester', '<', $semester)))
                ->get()
                ->groupBy('student_id')
                ->map(fn ($rows) => $rows->sortBy(fn ($r) => $r->ctcr)->last());

            $data['courses'] = $courses->map->only(['id', 'code', 'units']);
            $data['students'] = $regs->groupBy('student_id')->map(function ($rows) use ($gpa, $prior) {
                $student = $rows->first()->student;
                $attempts = [];
                $cells = [];
                $pending = false;

                foreach ($rows as $reg) {
                    $r = $reg->result;
                    $cells[$reg->course_id] = $r ? ['total' => $r->total, 'grade' => $r->grade] : null;
                    if ($r?->grade !== null) {
                        $attempts[] = ['code' => $reg->course->code, 'units' => $reg->course->units, 'point' => $r->point];
                    }
                    if (! $r || $r->scoreSheet?->status !== 'published') {
                        $pending = true;
                    }
                }

                $sem = $gpa->summarise($attempts);
                $p = $prior->get($student->id);
                $ctcr = ($p->ctcr ?? 0) + $sem['tcr'];
                $ctgp = ($p->ctgp ?? 0) + $sem['tgp'];
                $cgpa = $ctcr ? floor($ctgp / $ctcr * 100 + 1e-9) / 100 : 0;

                return [
                    'matric_no' => $student->matric_no,
                    'name' => $student->full_name,
                    'cells' => $cells,
                    'tcr' => $sem['tcr'], 'tce' => $sem['tce'], 'tgp' => $sem['tgp'], 'gpa' => $sem['gpa'],
                    'cgpa' => $cgpa,
                    'pending' => $pending,
                ];
            })->sortBy('matric_no')->values();
        }

        return Inertia::render('Exams/Broadsheet', [
            'programmes' => $programmes->map(fn ($p) => ['id' => $p->id, 'code' => $p->code, 'name' => $p->display_name]),
            'sessions' => AcademicSession::query()->orderByDesc('name')->get(['id', 'name']),
            'filters' => ['programme' => $programme?->code, 'level' => $level, 'semester' => $semester, 'session' => \App\Support\RouteTokens::sessionKey($session)],
            'programmeName' => $programme?->display_name,
            'sessionName' => $session->name,
            ...$data,
        ]);
    }

    public function transcripts(Request $request): Response
    {
        $depts = $this->departmentScope($request->user('staff'), []);
        $search = trim((string) $request->query('search'));

        $students = $search === '' ? [] : Student::query()
            ->with('programme:id,name,award')
            ->when($depts !== null, fn ($q) => $q->whereHas('programme', fn ($p) => $p->whereIn('department_id', $depts)))
            ->where(fn ($q) => $q->where('matric_no', 'like', "%{$search}%")->orWhere('surname', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%"))
            ->limit(25)->get()
            ->map(fn ($s) => ['id' => $s->id, 'matric_no' => $s->matric_no, 'name' => $s->full_name, 'programme' => $s->programme->display_name, 'level' => $s->current_level]);

        return Inertia::render('Exams/Transcripts', ['students' => $students, 'search' => $search]);
    }

    public function transcript(Request $request, Student $student, GpaCalculator $gpa): Response
    {
        $depts = $this->departmentScope($request->user('staff'), []);
        $student->load('programme.department.faculty', 'entrySession');
        abort_unless($depts === null || in_array((int) $student->programme->department_id, array_map('intval', $depts), true), 403);

        $semesters = ResultController::semestersFor($student);
        $last = end($semesters) ?: null;
        $cgpa = $last['summary']['cgpa'] ?? null;

        return Inertia::render('Shared/Transcript', [
            'title' => 'Academic transcript',
            'unofficial' => false,
            'verifyUrl' => \App\Services\DocumentVerifier::url('transcript', $student->id),
            'semesters' => $semesters,
            'overall' => $cgpa === null ? null : [
                'cgpa' => $cgpa,
                'class' => $gpa->degreeClass($cgpa),
                'units' => $last['summary']['ctce'],
                'remark' => $last['summary']['remark'],
                'carryovers' => $last['summary']['carryovers'] ?? [],
            ],
            'student' => [
                'name' => $student->full_name,
                'matric_no' => $student->matric_no,
                'programme' => $student->programme->display_name,
                'department' => $student->programme->department->name,
                'faculty' => $student->programme->department->faculty->name,
                'level' => $student->current_level,
                'entry' => $student->entrySession?->name,
                'status' => $student->status,
            ],
            'printedAt' => now()->format('j M Y'),
            'backUrl' => route('exams.transcripts'),
        ]);
    }

    public function grading(GradingService $grading): Response
    {
        return Inertia::render('Exams/Grading', [
            'scale' => $grading->scale(),
            'classes' => config('university.results.classes'),
            'limits' => ['ca' => config('university.results.ca_max'), 'exam' => config('university.results.exam_max')],
            'probation' => config('university.results.probation_below'),
        ]);
    }
}
