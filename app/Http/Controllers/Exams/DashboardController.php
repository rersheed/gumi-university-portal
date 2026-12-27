<?php

namespace App\Http\Controllers\Exams;

use App\Http\Controllers\Controller;
use App\Models\CourseAllocation;
use App\Models\ScoreSheet;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    use Concerns;

    public function index(Request $request): Response
    {
        $staff = $request->user('staff');
        $session = $this->sessionFrom($request);

        $allocations = CourseAllocation::query()
            ->where('staff_id', $staff->id)
            ->where('session_id', $session->id)
            ->with('course')
            ->get();

        $sheets = ScoreSheet::query()->where('session_id', $session->id)->whereIn('course_id', $allocations->pluck('course_id'))->get()->keyBy('course_id');

        $myCourses = $allocations->sortBy('course.code')->values()->map(function ($a) use ($sheets, $session) {
            $sheet = $sheets->get($a->course_id);
            $registered = $a->course->registrations()->where('session_id', $session->id)->count();

            return [
                'id' => $a->course->id,
                'code' => $a->course->code,
                'key' => $a->course->getRouteKey(),
                'title' => $a->course->title,
                'units' => $a->course->units,
                'semester' => $a->course->semester,
                'coordinator' => $a->is_coordinator,
                'registered' => $registered,
                'scored' => $sheet ? $sheet->results()->whereNotNull('grade')->count() : 0,
                'status' => $sheet?->status ?? 'not_started',
                'status_label' => $sheet?->status_label ?? 'Not started',
                'return_comment' => $sheet?->status === 'returned' ? $sheet->return_comment : null,
            ];
        });

        $queue = null;
        if ($staff->hasAnyRole(['hod', 'dean', 'exams_officer'])) {
            $depts = $this->departmentScope($staff, []);
            $base = ScoreSheet::query()->where('session_id', $session->id)
                ->when($depts !== null, fn ($q) => $q->whereHas('course', fn ($c) => $c->whereIn('department_id', $depts)));

            $queue = [
                'hod' => $staff->hasRole('hod') ? (clone $base)->where('status', 'submitted')->count() : null,
                'dean' => $staff->hasRole('dean') ? (clone $base)->where('status', 'hod_approved')->count() : null,
                'publish' => $staff->hasRole('exams_officer') ? (clone $base)->where('status', 'dean_approved')->count() : null,
                'published' => (clone $base)->where('status', 'published')->count(),
                'total' => (clone $base)->count(),
            ];
        }

        return Inertia::render('Exams/Dashboard', [
            'session' => $session->only(['id', 'name']),
            'myCourses' => $myCourses,
            'queue' => $queue,
            'limits' => ['ca' => config('university.results.ca_max'), 'exam' => config('university.results.exam_max')],
        ]);
    }
}
