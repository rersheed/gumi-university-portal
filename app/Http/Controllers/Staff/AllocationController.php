<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\ScopesToStaffUnit;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Department;
use App\Models\CourseAllocation;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AllocationController extends Controller
{
    use ScopesToStaffUnit;

    public function index(Request $request): Response
    {
        $staff = $request->user('staff');
        $depts = $this->departmentScope($staff);
        $session = $this->currentSession();

        // One department at a time: the whole university has thousands of courses.
        $departments = Department::query()->when($depts !== null, fn ($q) => $q->whereIn('id', $depts))->orderBy('name')->get(['id', 'code', 'name']);
        $department = $departments->firstWhere('code', (string) $request->query('department'))
            ?? $departments->firstWhere('id', $staff->department_id)
            ?? $departments->first();

        $courses = Course::query()
            ->where('department_id', $department?->id)
            ->with(['allocations' => fn ($q) => $q->where('session_id', $session->id)->with('staff:id,title,surname,first_name,other_names')])
            ->withCount(['registrations' => fn ($q) => $q->where('session_id', $session->id)])
            ->orderBy('level')->orderBy('code')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id, 'code' => $c->code, 'title' => $c->title, 'units' => $c->units,
                'level' => $c->level, 'semester' => $c->semester, 'students' => $c->registrations_count,
                'lecturers' => $c->allocations->map(fn ($a) => [
                    'id' => $a->id, 'name' => trim($a->staff->title.' '.$a->staff->full_name), 'coordinator' => $a->is_coordinator,
                ]),
            ]);

        return Inertia::render('Staff/Allocations', [
            'session' => $session->name,
            'departments' => $departments->map(fn ($d) => ['code' => $d->code, 'name' => $d->name]),
            'department' => $department?->code,
            'courses' => $courses,
            'lecturers' => Staff::query()
                ->where('cadre', 'academic')->where('status', 'active')
                ->when($depts !== null, fn ($q) => $q->whereIn('department_id', $depts))
                ->orderBy('surname')->get(['id', 'title', 'surname', 'first_name', 'other_names'])
                ->map(fn ($s) => ['id' => $s->id, 'name' => trim($s->title.' '.$s->full_name)]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $session = $this->currentSession();
        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'staff_id' => ['required', 'exists:staff,id', Rule::unique('course_allocations')->where('course_id', $request->input('course_id'))->where('session_id', $session->id)],
            'is_coordinator' => ['boolean'],
        ], ['staff_id.unique' => 'That lecturer is already assigned to this course.']);

        $this->authoriseCourse($request, (int) $data['course_id']);

        if (! empty($data['is_coordinator'])) {
            CourseAllocation::query()->where('course_id', $data['course_id'])->where('session_id', $session->id)->update(['is_coordinator' => false]);
        }

        CourseAllocation::create([...$data, 'session_id' => $session->id]);

        return back()->with('success', 'Lecturer assigned.');
    }

    public function destroy(Request $request, CourseAllocation $allocation): RedirectResponse
    {
        $this->authoriseCourse($request, $allocation->course_id);
        $allocation->delete();

        return back()->with('success', 'Assignment removed.');
    }

    private function authoriseCourse(Request $request, int $courseId): void
    {
        $depts = $this->departmentScope($request->user('staff'));
        if ($depts !== null) {
            abort_unless(in_array((int) Course::findOrFail($courseId)->department_id, array_map('intval', $depts), true), 403);
        }
    }
}
