<?php

namespace App\Http\Controllers\Exams;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\ScoreSheet;
use App\Services\GradingService;
use App\Services\ScoreSheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScoreSheetController extends Controller
{
    use Concerns;

    public function __construct(private ScoreSheetService $sheets, private GradingService $grading)
    {
    }

    public function show(Request $request, Course $course): Response
    {
        $staff = $request->user('staff');
        $session = $this->sessionFrom($request);
        abort_unless($this->canView($staff, $course, $session), 403, 'You are not assigned to this course.');

        $sheet = ScoreSheet::query()->where('course_id', $course->id)->where('session_id', $session->id)->first();

        $rows = CourseRegistration::query()
            ->where('course_registrations.course_id', $course->id)
            ->where('course_registrations.session_id', $session->id)
            ->join('students', 'students.id', '=', 'course_registrations.student_id')
            ->leftJoin('results', 'results.course_registration_id', '=', 'course_registrations.id')
            ->orderBy('students.matric_no')
            ->get([
                'course_registrations.id', 'course_registrations.is_carryover', 'students.matric_no',
                'students.surname', 'students.first_name', 'students.other_names',
                'results.ca', 'results.exam', 'results.total', 'results.grade',
            ])
            ->map(fn ($r) => [
                'id' => $r->id,
                'matric_no' => $r->matric_no,
                'name' => trim(mb_strtoupper($r->surname).' '.$r->first_name.' '.$r->other_names),
                'carryover' => (bool) $r->is_carryover,
                'ca' => $r->ca !== null ? (float) $r->ca : null,
                'exam' => $r->exam !== null ? (float) $r->exam : null,
                'total' => $r->total !== null ? (float) $r->total : null,
                'grade' => $r->grade,
            ]);

        $canEdit = $this->isAllocated($staff, $course, $session) && (! $sheet || $sheet->isEditable());

        return Inertia::render('Exams/ScoreSheet', [
            'course' => $course->only(['id', 'code', 'title', 'units', 'level', 'semester']) + ['key' => $course->getRouteKey()],
            'session' => $session->only(['id', 'name']),
            'sheet' => $sheet ? [
                'status' => $sheet->status,
                'status_label' => $sheet->status_label,
                'return_comment' => $sheet->return_comment,
                'submitted_at' => $sheet->submitted_at?->format('j M Y, g:i a'),
            ] : null,
            'rows' => $rows,
            'canEdit' => $canEdit,
            'limits' => ['ca' => config('university.results.ca_max'), 'exam' => config('university.results.exam_max')],
            'scale' => $this->grading->scale(),
        ]);
    }

    public function save(Request $request, Course $course): RedirectResponse
    {
        $staff = $request->user('staff');
        $session = $this->sessionFrom($request);
        abort_unless($this->isAllocated($staff, $course, $session), 403, 'Only lecturers assigned to this course can enter scores.');

        $data = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*.ca' => ['nullable'],
            'scores.*.exam' => ['nullable'],
        ]);

        $sheet = $this->sheets->forCourse($course, $session);
        $count = $this->sheets->saveScores($sheet, $data['scores'], $staff);

        return back()->with('success', "Saved scores for {$count} students.");
    }

    /** Accepts a CSV with columns: matric_no, ca, exam (a header row is optional). */
    public function upload(Request $request, Course $course): RedirectResponse
    {
        $staff = $request->user('staff');
        $session = $this->sessionFrom($request);
        abort_unless($this->isAllocated($staff, $course, $session), 403);

        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:1024']]);

        $regs = CourseRegistration::query()
            ->where('course_id', $course->id)->where('session_id', $session->id)
            ->join('students', 'students.id', '=', 'course_registrations.student_id')
            ->pluck('course_registrations.id', 'students.matric_no')
            ->mapWithKeys(fn ($id, $matric) => [strtoupper(trim($matric)) => $id]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $scores = [];
        $unknown = [];
        $line = 0;

        while (($cols = fgetcsv($handle)) !== false) {
            $line++;
            $matric = strtoupper(trim($cols[0] ?? ''));
            if ($matric === '' || ($line === 1 && ! $regs->has($matric) && ! is_numeric($cols[1] ?? null))) {
                continue; // blank line or header
            }
            if (! $regs->has($matric)) {
                $unknown[] = $matric;

                continue;
            }
            // Template columns are matric_no, name, ca, exam; a 3-column file is matric_no, ca, exam.
            [$ca, $exam] = count($cols) >= 4 ? [$cols[2], $cols[3]] : [$cols[1] ?? null, $cols[2] ?? null];
            $scores[$regs[$matric]] = ['ca' => trim((string) $ca), 'exam' => trim((string) $exam)];
        }
        fclose($handle);

        if (! $scores) {
            throw ValidationException::withMessages(['file' => 'No rows matched students registered for this course. Use the template download for the right format.']);
        }

        $count = $this->sheets->saveScores($this->sheets->forCourse($course, $session), $scores, $staff);
        $message = "Imported scores for {$count} students.";
        if ($unknown) {
            $message .= ' Skipped '.count($unknown).' matric numbers not registered for this course: '.implode(', ', array_slice($unknown, 0, 5)).(count($unknown) > 5 ? '…' : '');
        }

        return back()->with('success', $message);
    }

    public function template(Request $request, Course $course): StreamedResponse
    {
        $staff = $request->user('staff');
        $session = $this->sessionFrom($request);
        abort_unless($this->canView($staff, $course, $session), 403);

        $rows = CourseRegistration::query()
            ->where('course_registrations.course_id', $course->id)->where('course_registrations.session_id', $session->id)
            ->join('students', 'students.id', '=', 'course_registrations.student_id')
            ->leftJoin('results', 'results.course_registration_id', '=', 'course_registrations.id')
            ->orderBy('students.matric_no')
            ->get(['students.matric_no', 'students.surname', 'students.first_name', 'results.ca', 'results.exam']);

        $filename = str_replace(['/', ' '], '-', "{$course->code}_{$session->name}_scores.csv");

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['matric_no', 'name', 'ca', 'exam']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->matric_no, mb_strtoupper($r->surname).' '.$r->first_name, $r->ca, $r->exam]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function submit(Request $request, Course $course): RedirectResponse
    {
        $staff = $request->user('staff');
        $session = $this->sessionFrom($request);
        abort_unless($this->isAllocated($staff, $course, $session), 403);

        $this->sheets->submit($this->sheets->forCourse($course, $session), $staff);

        return redirect()->route('exams.dashboard')->with('success', "{$course->code} submitted to your Head of Department for approval.");
    }
}
