<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\ProgrammeCourse;
use App\Models\Student;
use App\Services\ResultComputationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CourseRegistrationController extends Controller
{
    public function __construct(private ResultComputationService $results)
    {
    }

    public function index(Request $request): Response
    {
        $student = $request->user('student')->load('programme');
        $session = $this->currentSession();
        $semester = (int) $request->query('semester', $session->current_semester);
        $semester = in_array($semester, [1, 2], true) ? $semester : 1;

        $blocked = $this->blockReason($student, $session, $semester);
        $window = $this->window($student, $session);

        $registered = CourseRegistration::query()
            ->where('student_id', $student->id)
            ->where('session_id', $session->id)
            ->where('semester', $semester)
            ->with('result:id,course_registration_id')
            ->get();

        return Inertia::render('Student/Courses', [
            'session' => $session->name,
            'semester' => $semester,
            'level' => $student->current_level,
            'limits' => ['min' => $student->programme->min_units, 'max' => $student->programme->max_units],
            'blocked' => $blocked,
            'available' => $this->availableCourses($student, $semester),
            'registeredIds' => $registered->pluck('course_id'),
            'lockedIds' => $registered->filter(fn ($r) => $r->result)->pluck('course_id'),
            'hasAnyRegistration' => CourseRegistration::query()->where('student_id', $student->id)->where('session_id', $session->id)->exists(),
            'window' => $window,
            'closesOn' => match ($window) {
                'registration' => $session->registration_closes_on?->format('j M Y'),
                'add_drop' => $session->add_drop_closes_on?->format('j M Y'),
                default => null,
            },
            'recentChanges' => \App\Models\CourseRegistrationLog::query()->where('student_id', $student->id)->where('session_id', $session->id)
                ->with('course:id,code')->latest('id')->limit(8)->get()
                ->map(fn ($l) => ['code' => $l->course->code, 'action' => $l->action, 'window' => $l->window, 'at' => $l->created_at?->format('j M Y, g:i a')]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $student = $request->user('student')->load('programme');
        $session = $this->currentSession();

        $data = $request->validate([
            'semester' => ['required', 'in:1,2'],
            'course_ids' => ['present', 'array'],
            'course_ids.*' => ['integer', 'distinct'],
        ]);
        $semester = (int) $data['semester'];

        if ($reason = $this->blockReason($student, $session, $semester)) {
            return back()->with('error', $reason);
        }
        $window = $this->window($student, $session);

        $available = $this->availableCourses($student, $semester)->keyBy('id');
        $chosen = collect($data['course_ids'])->map(fn ($id) => (int) $id);

        if ($unknown = $chosen->reject(fn ($id) => $available->has($id))->first()) {
            throw ValidationException::withMessages(['course_ids' => 'One of the selected courses is not available to you this semester.']);
        }

        $mustTake = $available->filter(fn ($c) => $c['is_carryover'] || $c['status'] === 'C')->keys();
        if ($missing = $mustTake->diff($chosen)->map(fn ($id) => $available[$id]['code'])->values()->all()) {
            throw ValidationException::withMessages(['course_ids' => 'You must register '.implode(', ', $missing).' (compulsory or carry-over).']);
        }

        $units = $chosen->sum(fn ($id) => $available[$id]['units']);
        $min = $student->programme->min_units;
        $max = $student->programme->max_units;
        $offered = $available->sum('units');

        if ($units > $max) {
            throw ValidationException::withMessages(['course_ids' => "You selected {$units} units. The maximum is {$max}; remove an elective."]);
        }
        if ($units < min($min, $offered)) {
            throw ValidationException::withMessages(['course_ids' => "You selected {$units} units. The minimum is {$min}; add an elective."]);
        }

        DB::transaction(function () use ($student, $session, $semester, $chosen, $available, $window) {
            $existing = CourseRegistration::query()
                ->where('student_id', $student->id)
                ->where('session_id', $session->id)
                ->where('semester', $semester)
                ->with('result:id,course_registration_id')
                ->get()
                ->keyBy('course_id');

            // Courses that already have scores cannot be dropped.
            foreach ($existing as $courseId => $reg) {
                if (! $chosen->contains($courseId)) {
                    if ($reg->result) {
                        throw ValidationException::withMessages(['course_ids' => "{$available[$courseId]['code']} already has a score and cannot be dropped."]);
                    }
                    $reg->delete();
                    \App\Models\CourseRegistrationLog::create(['student_id' => $student->id, 'course_id' => $courseId, 'session_id' => $session->id, 'action' => 'dropped', 'window' => $window]);
                }
            }

            foreach ($chosen as $courseId) {
                if (! $existing->has($courseId)) {
                    CourseRegistration::create([
                        'student_id' => $student->id,
                        'course_id' => $courseId,
                        'session_id' => $session->id,
                        'semester' => $semester,
                        'level' => $student->current_level,
                        'is_carryover' => $available[$courseId]['is_carryover'],
                    ]);
                    \App\Models\CourseRegistrationLog::create(['student_id' => $student->id, 'course_id' => $courseId, 'session_id' => $session->id, 'action' => 'added', 'window' => $window]);
                }
            }
        });

        AuditLog::record('courses.registered', $student, ['session' => $session->name, 'semester' => $semester, 'courses' => $chosen->all()]);

        return back()->with('success', "Registration saved: {$chosen->count()} courses, {$units} units.");
    }

    /** All sessions the student has registered courses in ("Previous registrations"). */
    public function history(Request $request): Response
    {
        $student = $request->user('student');

        $sessions = CourseRegistration::query()
            ->where('student_id', $student->id)
            ->with(['course:id,code,title,units', 'session:id,name'])
            ->get()
            ->groupBy('session_id')
            ->map(fn ($regs) => [
                'session_id' => $regs->first()->session_id,
                'session' => $regs->first()->session->name,
                'level' => $regs->max('level'),
                'semesters' => $regs->groupBy('semester')->sortKeys()->map(fn ($list, $sem) => [
                    'semester' => $sem,
                    'units' => $list->sum(fn ($r) => $r->course->units),
                    'courses' => $list->sortBy('course.code')->values()->map(fn ($r) => [
                        'code' => $r->course->code, 'title' => $r->course->title, 'units' => $r->course->units, 'carryover' => $r->is_carryover,
                    ]),
                ])->values(),
            ])
            ->sortByDesc('session')
            ->values();

        return Inertia::render('Student/RegistrationHistory', ['sessions' => $sessions]);
    }

    public function form(Request $request): Response
    {
        $student = $request->user('student')->load('programme.department.faculty');
        $session = $this->sessionFor($request, $student);

        return Inertia::render('Student/CourseForm', [
            'title' => 'Course registration form',
            'verifyUrl' => \App\Services\DocumentVerifier::url('course_form', $student->id.'-'.$session->id),
            ...$this->printData($student, $session),
        ]);
    }

    public function examCard(Request $request): Response|RedirectResponse
    {
        $student = $request->user('student')->load('programme.department.faculty');
        $session = $this->currentSession();

        if (! $session->exam_card_open) {
            return redirect()->route('student.dashboard')->with('error', 'Examination cards are not available yet. Watch for the announcement.');
        }
        if (! $student->hasPaidFeesFor($session, (int) $session->current_semester)) {
            return redirect()->route('student.fees')->with('error', 'Pay your school fees to get an examination card.');
        }

        return Inertia::render('Student/CourseForm', [
            'title' => 'Examination card',
            'isExamCard' => true,
            'verifyUrl' => \App\Services\DocumentVerifier::url('exam_card', $student->id.'-'.$session->id),
            ...$this->printData($student, $session),
        ]);
    }

    private function printData(Student $student, AcademicSession $session): array
    {
        $courses = CourseRegistration::query()
            ->where('student_id', $student->id)
            ->where('session_id', $session->id)
            ->with('course:id,code,title,units')
            ->orderBy('semester')
            ->get()
            ->groupBy('semester')
            ->map(fn (Collection $regs) => $regs->sortBy('course.code')->values()->map(fn ($r) => [
                'code' => $r->course->code,
                'title' => $r->course->title,
                'units' => $r->course->units,
                'carryover' => $r->is_carryover,
            ]));

        return [
            'session' => $session->name,
            'student' => [
                'name' => $student->full_name,
                'matric_no' => $student->matric_no,
                'level' => $student->current_level,
                'programme' => $student->programme->display_name,
                'department' => $student->programme->department->name,
                'faculty' => $student->programme->department->faculty->name,
                'photo_url' => $student->photo_path ? route('files.show', ['student-photo', $student->id]) : null,
            ],
            'semesters' => $courses,
            'printedAt' => now()->format('j M Y, g:i a'),
        ];
    }

    /** Which window lets this student change registrations right now, or null when none is open. */
    private function window(Student $student, AcademicSession $session): ?string
    {
        return match (true) {
            $session->registrationIsOpen() => 'registration',
            $session->addDropIsOpen() => 'add_drop',
            $student->hasOverride($session, 'registration') => 'override',
            default => null,
        };
    }

    private function blockReason(Student $student, AcademicSession $session, int $semester): ?string
    {
        return match (true) {
            $student->status !== 'active' => 'Your student status is '.$student->status.'. Contact the Registry before registering.',
            ! $this->window($student, $session) => "Course registration and add/drop for {$session->name} are closed. If you have a good reason, ask the ICT Directorate or Registry to open the portal for you.",
            ! $student->hasPaidFeesFor($session, $semester) => $semester === 2 && $student->feeClearance($session) === 'first'
                ? 'Pay the balance of your school fees to register second semester courses.'
                : "Pay your {$session->name} school fees before registering courses.",
            default => null,
        };
    }

    private function sessionFor(Request $request, Student $student): AcademicSession
    {
        $value = $request->query('session');

        return $value === null || $value === ''
            ? $this->currentSession()
            : \App\Support\RouteTokens::findSession((string) $value);
    }

    /** Curriculum courses for the student's level and semester, plus outstanding carry-overs offered this semester. */
    private function availableCourses(Student $student, int $semester): Collection
    {
        $curriculum = ProgrammeCourse::query()
            ->where('programme_id', $student->programme_id)
            ->where('level', $student->current_level)
            ->where('semester', $semester)
            ->with('course')
            ->get()
            ->map(fn ($pc) => [
                'id' => $pc->course->id,
                'code' => $pc->course->code,
                'title' => $pc->course->title,
                'units' => $pc->course->units,
                'status' => $pc->status,
                'is_carryover' => false,
            ]);

        $carryCodes = $this->results->outstandingCarryoverCodes($student);
        $carryovers = $carryCodes
            ? Course::query()->whereIn('code', $carryCodes)->where('semester', $semester)->get()->map(fn ($c) => [
                'id' => $c->id, 'code' => $c->code, 'title' => $c->title, 'units' => $c->units,
                'status' => 'C', 'is_carryover' => true,
            ])
            : collect();

        return $carryovers->concat($curriculum->reject(fn ($c) => in_array($c['code'], $carryCodes, true)))
            ->sortBy([['is_carryover', 'desc'], ['status', 'asc'], ['code', 'asc']])
            ->values();
    }
}
