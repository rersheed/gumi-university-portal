<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\ScopesToStaffUnit;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Department;
use App\Models\Programme;
use App\Models\ProgrammeCourse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CurriculumController extends Controller
{
    use ScopesToStaffUnit;

    public function index(Request $request): Response
    {
        $depts = $this->departmentScope($request->user('staff'));
        $programmes = Programme::query()->when($depts !== null, fn ($q) => $q->whereIn('department_id', $depts))->orderBy('name')->get(['id', 'code', 'name', 'award', 'duration_years', 'level_type']);
        $token = (string) $request->query('programme');
        $programme = $token === '' ? null : (
            ctype_digit($token) ? $programmes->firstWhere('id', (int) $token) : $programmes->firstWhere('code', $token)
        );
        $programme ??= $programmes->first();

        return Inertia::render('Staff/Curriculum', [
            'programmes' => $programmes,
            'programme' => $programme,
            'entries' => $programme ? ProgrammeCourse::query()
                ->where('programme_id', $programme->id)
                ->with('course:id,code,title,units')
                ->orderBy('level')->orderBy('semester')
                ->get()
                ->sortBy('course.code')
                ->groupBy(fn ($e) => $e->level.'-'.$e->semester)
                : [],
            // Courses offered by the programme's faculty, plus General Studies: the whole catalogue is thousands of courses.
            'courses' => $programme ? Course::query()
                ->whereIn('department_id', Department::query()
                    ->where('faculty_id', Department::query()->whereKey(Programme::whereKey($programme->id)->value('department_id'))->value('faculty_id'))
                    ->orWhere('name', 'like', '%General Studies%')
                    ->select('id'))
                ->orderBy('code')->get(['id', 'code', 'title', 'units', 'level', 'semester']) : [],
            'allProgrammes' => Programme::query()->orderBy('name')->get(['id', 'name', 'award']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'programme_id' => ['required', 'exists:programmes,id'],
            'course_id' => ['required', 'exists:courses,id', Rule::unique('programme_courses')->where('programme_id', $request->input('programme_id'))],
            'status' => ['required', Rule::in(['C', 'R', 'E'])],
        ], ['course_id.unique' => 'That course is already in this programme\'s curriculum.']);

        $this->authoriseProgramme($request, (int) $data['programme_id']);
        $course = Course::findOrFail($data['course_id']);

        ProgrammeCourse::create([...$data, 'level' => $course->level, 'semester' => $course->semester]);

        return back()->with('success', "{$course->code} added.");
    }

    /** Start a programme's curriculum from another one (the old "Manage Groups" degree plans). */
    public function copy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'programme_id' => ['required', 'exists:programmes,id'],
            'from_programme_id' => ['required', 'exists:programmes,id', 'different:programme_id'],
        ]);
        $this->authoriseProgramme($request, (int) $data['programme_id']);

        $copied = 0;
        foreach (ProgrammeCourse::where('programme_id', $data['from_programme_id'])->get() as $entry) {
            $row = ProgrammeCourse::firstOrCreate(
                ['programme_id' => $data['programme_id'], 'course_id' => $entry->course_id],
                ['level' => $entry->level, 'semester' => $entry->semester, 'status' => $entry->status]
            );
            $copied += $row->wasRecentlyCreated ? 1 : 0;
        }

        return back()->with('success', "Copied {$copied} courses. Courses already in this curriculum were left as they were.");
    }

    /** Change a course between compulsory, required and elective ("Manage Courses Status"). */
    public function updateStatus(Request $request, ProgrammeCourse $programmeCourse): RedirectResponse
    {
        $this->authoriseProgramme($request, $programmeCourse->programme_id);
        $programmeCourse->update($request->validate(['status' => ['required', Rule::in(['C', 'R', 'E'])]]));

        return back()->with('success', 'Course status updated.');
    }

    public function destroy(Request $request, ProgrammeCourse $programmeCourse): RedirectResponse
    {
        $this->authoriseProgramme($request, $programmeCourse->programme_id);
        $programmeCourse->delete();

        return back()->with('success', 'Course removed from the curriculum.');
    }

    private function authoriseProgramme(Request $request, int $programmeId): void
    {
        $depts = $this->departmentScope($request->user('staff'));
        if ($depts !== null) {
            abort_unless(in_array((int) Programme::findOrFail($programmeId)->department_id, array_map('intval', $depts), true), 403);
        }
    }
}
