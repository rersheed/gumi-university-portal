<?php

namespace App\Http\Controllers\Exams;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\ExamTimetableEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Examination and CBT timetable. Students see their own slip under Examinations. */
class TimetableController extends Controller
{
    public function index(Request $request): Response
    {
        $sessionValue = $request->query('session');
        $session = $sessionValue === null || $sessionValue === ''
            ? $this->currentSession()
            : \App\Support\RouteTokens::findSession((string) $sessionValue);
        $semester = in_array($request->integer('semester', $session->current_semester), [1, 2], true) ? $request->integer('semester', $session->current_semester) : 1;

        $registered = CourseRegistration::query()->where('session_id', $session->id)->where('semester', $semester)
            ->selectRaw('course_id, count(*) n')->groupBy('course_id')->pluck('n', 'course_id');
        $entries = ExamTimetableEntry::query()->where('session_id', $session->id)->where('semester', $semester)
            ->with('course:id,code,title')->orderBy('exam_date')->orderBy('starts_at')->get();

        // Clashes: the same student sitting two papers that overlap.
        $clashes = [];
        $byDay = $entries->groupBy(fn ($e) => $e->exam_date->toDateString());
        foreach ($byDay as $day) {
            foreach ($day as $i => $a) {
                foreach ($day->slice($i + 1) as $b) {
                    if ($a->starts_at < $b->ends_at && $b->starts_at < $a->ends_at) {
                        $shared = CourseRegistration::query()->where('session_id', $session->id)->where('course_id', $a->course_id)
                            ->whereIn('student_id', CourseRegistration::query()->where('session_id', $session->id)->where('course_id', $b->course_id)->select('student_id'))
                            ->count();
                        if ($shared) {
                            $clashes[] = "{$a->course->code} and {$b->course->code} overlap on {$a->exam_date->format('j M')} for {$shared} students.";
                        }
                    }
                }
            }
        }

        return Inertia::render('Exams/Timetable', [
            'session' => $session->only(['id', 'name']),
            'sessions' => AcademicSession::query()->orderByDesc('name')->get(['id', 'name']),
            'semester' => $semester,
            'entries' => $entries->map(fn ($e) => [
                'id' => $e->id, 'course_id' => $e->course_id, 'code' => $e->course->code, 'title' => $e->course->title,
                'exam_date' => $e->exam_date->toDateString(), 'date_label' => $e->exam_date->format('D j M Y'),
                'starts_at' => substr($e->starts_at, 0, 5), 'ends_at' => substr($e->ends_at, 0, 5),
                'venue' => $e->venue, 'mode' => $e->mode, 'students' => (int) ($registered[$e->course_id] ?? 0),
            ]),
            'unscheduled' => Course::query()->whereIn('id', $registered->keys())->whereNotIn('id', $entries->pluck('course_id'))
                ->orderBy('code')->get(['id', 'code', 'title'])->map(fn ($c) => $c->only(['id', 'code', 'title']) + ['students' => (int) $registered[$c->id]]),
            // Only papers someone sits: courses registered this semester (plus any already on the timetable).
            'courses' => Course::query()->whereIn('id', $registered->keys()->merge($entries->pluck('course_id'))->unique())->orderBy('code')->get(['id', 'code', 'title']),
            'clashes' => $clashes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        ExamTimetableEntry::updateOrCreate(['session_id' => $data['session_id'], 'course_id' => $data['course_id']], $data);

        return back()->with('success', 'Timetable saved.');
    }

    public function update(Request $request, ExamTimetableEntry $entry): RedirectResponse
    {
        $entry->update($this->validated($request, $entry));

        return back()->with('success', 'Timetable updated.');
    }

    public function destroy(ExamTimetableEntry $entry): RedirectResponse
    {
        $entry->delete();

        return back()->with('success', 'Removed from the timetable.');
    }

    private function validated(Request $request, ?ExamTimetableEntry $entry = null): array
    {
        return $request->validate([
            'session_id' => ['required', 'exists:academic_sessions,id'],
            'semester' => ['required', 'in:1,2'],
            'course_id' => ['required', 'exists:courses,id', Rule::unique('exam_timetable')->where('session_id', $request->input('session_id'))->ignore($entry?->id)],
            'exam_date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'venue' => ['required', 'string', 'max:120'],
            'mode' => ['required', Rule::in(['CBT', 'Paper'])],
        ], ['course_id.unique' => 'That course is already on the timetable.']);
    }
}
