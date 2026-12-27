<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AdmissionSchool;
use App\Models\AdmissionWindow;
use App\Models\AuditLog;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Super admin: colleges, the schools and institutions under them, directorates, and who serves each one. */
class UnitController extends Controller
{
    public function index(): Response
    {
        $units = AdmissionSchool::query()
            ->whereNull('parent_id')
            ->with(['children.assignments.staff:id,staff_no,title,surname,first_name', 'assignments.staff:id,staff_no,title,surname,first_name'])
            ->orderBy('sort')
            ->get()
            ->map(fn (AdmissionSchool $unit) => $this->present($unit));

        return Inertia::render('Staff/Units', [
            'units' => $units,
            'staff' => Staff::query()->where('status', 'active')->orderBy('surname')->get(['id', 'staff_no', 'title', 'surname', 'first_name'])
                ->map(fn (Staff $s) => ['id' => $s->id, 'label' => trim($s->staff_no.' '.trim($s->title.' '.$s->full_name))]),
            'kinds' => AdmissionSchool::KINDS,
            'modes' => collect(AdmissionSchool::MODES)->map(fn ($mode, $value) => ['value' => $value, 'label' => $mode['label']])->values(),
            'colleges' => AdmissionSchool::query()->where('kind', 'college')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['sort'] = (int) AdmissionSchool::query()->max('sort') + 1;

        $unit = AdmissionSchool::create($data);
        $this->windowFor($unit);
        AuditLog::record('unit.created', $unit);

        return back()->with('success', "{$unit->name} added.");
    }

    public function update(Request $request, AdmissionSchool $school): RedirectResponse
    {
        $data = $this->validated($request, $school);
        $school->update($data);
        $this->windowFor($school);
        AuditLog::record('unit.updated', $school);

        return back()->with('success', "{$school->name} updated.");
    }

    public function assign(Request $request, AdmissionSchool $school): RedirectResponse
    {
        $data = $request->validate([
            'director' => ['array'],
            'director.*' => ['integer', 'exists:staff,id'],
            'ict' => ['array'],
            'ict.*' => ['integer', 'exists:staff,id'],
            'bursary' => ['array'],
            'bursary.*' => ['integer', 'exists:staff,id'],
        ]);

        DB::transaction(function () use ($school, $data) {
            $school->assignments()->delete();
            foreach (['director', 'ict', 'bursary'] as $duty) {
                foreach (array_unique($data[$duty] ?? []) as $staffId) {
                    $school->assignments()->create(['staff_id' => $staffId, 'duty' => $duty]);
                }
            }
        });
        AuditLog::record('unit.assigned', $school, $data);

        return back()->with('success', "Officers updated for {$school->name}.");
    }

    private function present(AdmissionSchool $unit): array
    {
        return [
            'id' => $unit->id,
            'slug' => $unit->slug,
            'code' => $unit->code,
            'kind' => $unit->kind,
            'kind_label' => AdmissionSchool::KINDS[$unit->kind] ?? $unit->kind,
            'name' => $unit->name,
            'audience' => $unit->audience,
            'summary' => $unit->summary,
            'entry_modes' => $unit->entry_modes ?? [],
            'accepts_applications' => $unit->accepts_applications,
            'parent_id' => $unit->parent_id,
            'officers' => $this->officers($unit),
            'children' => $unit->children->map(fn (AdmissionSchool $child) => $this->present($child))->values(),
        ];
    }

    private function officers(AdmissionSchool $unit): array
    {
        $grouped = ['director' => [], 'ict' => [], 'bursary' => []];
        foreach ($unit->assignments as $assignment) {
            if (! isset($grouped[$assignment->duty]) || ! $assignment->staff) {
                continue;
            }
            $grouped[$assignment->duty][] = [
                'id' => $assignment->staff->id,
                'label' => trim($assignment->staff->staff_no.' '.trim($assignment->staff->title.' '.$assignment->staff->full_name)),
            ];
        }

        return $grouped;
    }

    private function validated(Request $request, ?AdmissionSchool $current = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:12', Rule::unique('admission_schools', 'code')->ignore($current?->id)],
            'kind' => ['required', Rule::in(array_keys(AdmissionSchool::KINDS))],
            'parent_id' => ['nullable', 'exists:admission_schools,id'],
            'audience' => ['nullable', 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'entry_modes' => ['array'],
            'entry_modes.*' => ['string', Rule::in(array_keys(AdmissionSchool::MODES))],
        ]);

        $data['code'] = strtoupper(str_replace(' ', '', $data['code']));
        $data['accepts_applications'] = $data['kind'] !== 'directorate';
        $parent = $data['parent_id'] ? AdmissionSchool::query()->find($data['parent_id']) : null;

        if ($data['kind'] === 'college' || $data['kind'] === 'directorate') {
            $data['parent_id'] = null;
        } elseif ($parent && $parent->kind !== 'college') {
            throw ValidationException::withMessages(['parent_id' => 'A school or institution can only sit under a college.']);
        }
        if ($current && $parent && $parent->id === $current->id) {
            throw ValidationException::withMessages(['parent_id' => 'A unit cannot sit under itself.']);
        }
        if ($data['accepts_applications'] && empty($data['entry_modes'])) {
            throw ValidationException::withMessages(['entry_modes' => 'Choose at least one way to apply.']);
        }
        if (! $data['accepts_applications']) {
            $data['entry_modes'] = [];
            $data['audience'] = $data['audience'] ?: 'University directorate';
            $data['summary'] = $data['summary'] ?: $data['name'];
        }

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'unit';
        $slug = $base;
        $n = 2;
        while (AdmissionSchool::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    private function windowFor(AdmissionSchool $unit): void
    {
        $session = AcademicSession::current();
        if (! $session || ! $unit->accepts_applications) {
            return;
        }
        AdmissionWindow::firstOrCreate(
            ['session_id' => $session->id, 'admission_school_id' => $unit->id],
            ['is_open' => false],
        );
    }
}
