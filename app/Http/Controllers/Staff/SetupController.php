<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AdmissionSchool;
use App\Models\AdmissionWindow;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Programme;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One controller for the simple reference tables an administrator maintains.
 * Each resource declares its model, columns shown in the table, and validation rules.
 */
class SetupController extends Controller
{
    public const RESOURCES = ['faculties', 'departments', 'programmes', 'sessions', 'courses'];

    private function definition(string $resource, ?int $id = null): array
    {
        return match ($resource) {
            'faculties' => [
                'model' => Faculty::class,
                'title' => 'Faculties',
                'with' => [],
                'rules' => [
                    'name' => ['required', 'string', 'max:150', Rule::unique('faculties')->ignore($id)],
                    'code' => ['required', 'string', 'max:10', Rule::unique('faculties')->ignore($id)],
                ],
            ],
            'departments' => [
                'model' => Department::class,
                'title' => 'Departments',
                'with' => ['faculty:id,name'],
                'rules' => [
                    'faculty_id' => ['required', 'exists:faculties,id'],
                    'name' => ['required', 'string', 'max:150'],
                    'code' => ['required', 'string', 'max:10', Rule::unique('departments')->ignore($id)],
                    'public_email' => ['nullable', 'email', 'max:191'],
                ],
            ],
            'programmes' => [
                'model' => Programme::class,
                'title' => 'Programmes',
                'with' => ['department:id,name'],
                'rules' => [
                    'department_id' => ['required', 'exists:departments,id'],
                    'name' => ['required', 'string', 'max:150'],
                    'code' => ['required', 'string', 'max:30', Rule::unique('programmes')->ignore($id)],
                    'award' => ['required', 'string', 'max:30'],
                    'level_type' => ['required', Rule::in(['UG', 'PG'])],
                    'study_mode' => ['required', Rule::in(['regular', 'part_time', 'professional'])],
                    'duration_years' => ['required', 'integer', 'between:1,7'],
                    'levels' => ['required', 'array', 'min:1'],
                    'levels.*' => ['integer', Rule::in(config('university.levels'))],
                    'min_units' => ['required', 'integer', 'between:1,40'],
                    'max_units' => ['required', 'integer', 'between:1,40', 'gte:min_units'],
                    'is_active' => ['boolean'],
                ],
            ],
            'sessions' => [
                'model' => AcademicSession::class,
                'title' => 'Academic sessions',
                'with' => [],
                'rules' => [
                    'name' => ['required', 'regex:/^\d{4}\/\d{4}$/', Rule::unique('academic_sessions')->ignore($id)],
                    'starts_on' => ['nullable', 'date'],
                    'ends_on' => ['nullable', 'date', 'after:starts_on'],
                    'current_semester' => ['required', 'in:1,2'],
                    'registration_open' => ['boolean'],
                    'registration_closes_on' => ['nullable', 'date'],
                    'add_drop_open' => ['boolean'],
                    'add_drop_closes_on' => ['nullable', 'date'],
                    'exam_card_open' => ['boolean'],
                    'admission_open' => ['boolean'],
                ],
            ],
            'courses' => [
                'model' => Course::class,
                'title' => 'Courses',
                'with' => ['department:id,name'],
                'rules' => [
                    'department_id' => ['required', 'exists:departments,id'],
                    // Unique within the department: imported curricula can reuse a code across departments.
                    'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z]{2,6}\s?\d{3}[A-Z]?$/', Rule::unique('courses')->where('department_id', request()->input('department_id'))->ignore($id)],
                    'title' => ['required', 'string', 'max:150'],
                    'units' => ['required', 'integer', 'between:0,6'],
                    'level' => ['required', 'integer', Rule::in(config('university.levels'))],
                    'semester' => ['required', 'in:1,2'],
                ],
            ],
        };
    }

    public function index(Request $request, string $resource): Response
    {
        $def = $this->definition($resource);
        $query = $def['model']::query()->with($def['with']);

        if ($resource === 'sessions') {
            $query->with(['windows.school:id,code,name']);
        }

        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where($resource === 'courses' ? 'title' : 'name', 'like', "%{$search}%")
                ->orWhere($resource === 'sessions' ? 'name' : 'code', 'like', "%{$search}%"));
        }

        $query->orderBy($resource === 'sessions' ? 'name' : ($resource === 'courses' ? 'code' : 'name'), $resource === 'sessions' ? 'desc' : 'asc');

        return Inertia::render('Staff/Setup', [
            'resource' => $resource,
            'title' => $def['title'],
            'rows' => $query->paginate(50)->withQueryString(),
            'search' => $search,
            'options' => [
                'levels' => config('university.levels'),
                'faculties' => Faculty::query()->orderBy('name')->get(['id', 'name']),
                'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
                'schools' => AdmissionSchool::query()->applicationForms()->with('parent:id,name')->orderBy('sort')->get(['id', 'parent_id', 'code', 'name'])
                    ->map(fn (AdmissionSchool $school) => [
                        'code' => $school->code,
                        'name' => $school->parent ? $school->parent->name.' — '.$school->name : $school->name,
                    ]),
            ],
        ]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $def = $this->definition($resource);
        [$data, $schools] = $this->validated($request, $resource, $def['rules']);

        $model = $def['model']::create($data);
        $this->syncSchools($resource, $model, $schools);
        AuditLog::record("setup.{$resource}.created", $model);

        return back()->with('success', 'Saved.');
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $def = $this->definition($resource, $id);
        $model = $def['model']::findOrFail($id);
        [$data, $schools] = $this->validated($request, $resource, $def['rules']);

        $model->update($data);
        $this->syncSchools($resource, $model, $schools);
        AuditLog::record("setup.{$resource}.updated", $model);

        return back()->with('success', 'Saved.');
    }

    public function destroy(string $resource, int $id): RedirectResponse
    {
        $def = $this->definition($resource);
        $model = $def['model']::findOrFail($id);

        try {
            $model->delete();
        } catch (QueryException) {
            return back()->with('error', 'This record is in use (for example by students, courses or results) and cannot be deleted.');
        }
        AuditLog::record("setup.{$resource}.deleted", null, ['id' => $id]);

        return back()->with('success', 'Deleted.');
    }

    public function makeCurrent(AcademicSession $session): RedirectResponse
    {
        $session->makeCurrent();
        AuditLog::record('setup.sessions.current', $session);

        return back()->with('success', "{$session->name} is now the current session.");
    }

    /** @return array{0: array, 1: ?array} */
    private function validated(Request $request, string $resource, array $rules): array
    {
        if ($resource === 'sessions') {
            $rules['schools'] = ['nullable', 'array'];
            $rules['schools.*'] = ['boolean'];
        }

        $data = $this->normalise($resource, $request->validate($rules, ['levels.required' => 'Tick at least one level for this programme.']));
        if ($resource === 'programmes') {
            $data['levels'] = collect($data['levels'])->map(fn ($l) => (int) $l)->unique()->sort()->values()->all();
        }
        $schools = $data['schools'] ?? null;
        unset($data['schools']);

        return [$data, $schools];
    }

    private function syncSchools(string $resource, mixed $model, ?array $schools): void
    {
        if ($resource !== 'sessions' || $schools === null || ! $model instanceof AcademicSession) {
            return;
        }

        foreach ($schools as $code => $open) {
            $school = AdmissionSchool::query()->where('code', $code)->first();
            if (! $school) {
                continue;
            }
            AdmissionWindow::updateOrCreate(
                ['session_id' => $model->id, 'admission_school_id' => $school->id],
                ['is_open' => (bool) $open],
            );
        }

        $model->update([
            'admission_open' => AdmissionWindow::query()->where('session_id', $model->id)->where('is_open', true)->exists(),
        ]);
    }

    private function normalise(string $resource, array $data): array
    {
        if (isset($data['code'])) {
            $data['code'] = strtoupper(str_replace(' ', '', $data['code']));
        }

        return $data;
    }
}
