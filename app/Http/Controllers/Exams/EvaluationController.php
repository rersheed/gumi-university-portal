<?php

namespace App\Http\Controllers\Exams;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\CourseAllocation;
use App\Models\CourseEvaluation;
use App\Models\CourseRegistration;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Results of the Student Evaluation Form, per course. Never shows who wrote what. */
class EvaluationController extends Controller
{
    use Concerns;

    public function index(Request $request): Response
    {
        $staff = $request->user('staff');
        $session = $this->sessionFrom($request);
        $depts = $this->departmentScope($staff, []);

        $evaluations = CourseEvaluation::query()->where('session_id', $session->id)
            ->when($depts !== null, fn ($q) => $q->whereHas('course', fn ($c) => $c->whereIn('department_id', $depts)))
            ->get()->groupBy('course_id');
        $courses = Course::query()->whereIn('id', $evaluations->keys())->orderBy('code')->get(['id', 'code', 'title'])->keyBy('id');
        $registered = CourseRegistration::query()->where('session_id', $session->id)->whereIn('course_id', $evaluations->keys())
            ->selectRaw('course_id, count(*) n')->groupBy('course_id')->pluck('n', 'course_id');
        $lecturers = CourseAllocation::query()->where('session_id', $session->id)->whereIn('course_id', $evaluations->keys())
            ->with('staff:id,title,surname,first_name,other_names')->get()->groupBy('course_id');

        $selected = $request->filled('course')
            ? \App\Support\RouteTokens::courseId((string) $request->query('course'))
            : $evaluations->keys()->first();

        return Inertia::render('Exams/Evaluations', [
            'session' => $session->only(['id', 'name']),
            'sessions' => AcademicSession::query()->orderByDesc('name')->get(['id', 'name']),
            'questions' => CourseEvaluation::QUESTIONS,
            'courses' => $courses->map(function ($c) use ($evaluations, $registered, $lecturers) {
                $list = $evaluations[$c->id];
                $avg = collect(CourseEvaluation::QUESTIONS)->keys()->map(fn ($q) => $list->avg(fn ($e) => $e->ratings[$q] ?? null))->avg();

                return [
                    'id' => $c->id, 'code' => $c->code, 'title' => $c->title, 'responses' => $list->count(), 'registered' => (int) ($registered[$c->id] ?? 0),
                    'average' => round($avg, 2),
                    'lecturers' => ($lecturers[$c->id] ?? collect())->map(fn ($a) => trim($a->staff->title.' '.$a->staff->full_name))->values(),
                ];
            })->values(),
            'detail' => $selected && isset($evaluations[$selected]) ? [
                'course' => $courses[$selected]->only(['code', 'title']),
                'averages' => collect(CourseEvaluation::QUESTIONS)->map(fn ($label, $q) => [
                    'question' => $label, 'average' => round($evaluations[$selected]->avg(fn ($e) => $e->ratings[$q] ?? null), 2),
                ])->values(),
                // Comments are shuffled so their order cannot be matched to registration order.
                'comments' => $evaluations[$selected]->pluck('comment')->filter()->shuffle()->values(),
            ] : null,
        ]);
    }
}
