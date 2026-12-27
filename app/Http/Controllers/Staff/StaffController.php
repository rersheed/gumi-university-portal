<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** HR directory: create staff accounts and manage their roles. */
class StaffController extends Controller
{
    public function index(Request $request): Response
    {
        $staff = Staff::query()
            ->with(['department:id,name', 'faculty:id,name'])
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('staff_no', 'like', "%{$s}%")->orWhere('surname', 'like', "%{$s}%")
                ->orWhere('first_name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->when($request->query('cadre'), fn ($q, $c) => $q->where('cadre', $c))
            ->orderBy('surname')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Staff/Directory', [
            'staff' => $staff,
            'filters' => $request->only(['search', 'cadre']),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'faculties' => Faculty::query()->orderBy('name')->get(['id', 'name']),
            'roles' => config('university.roles'),
            'canAssignAdmin' => $request->user('staff')->isSuperAdmin(),
            'nextRow' => \App\Support\StaffNumber::nextRow(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $temporary = Str::upper(Str::random(4)).random_int(1000, 9999);

        $member = Staff::create([...$data, 'password' => $temporary]);
        AuditLog::record('staff.created', $member);

        return back()->with('success', "Account created for {$member->full_name}. Temporary password: {$temporary}");
    }

    public function update(Request $request, Staff $member): RedirectResponse
    {
        $data = $this->validated($request, $member);

        $member->update($data);
        AuditLog::record('staff.updated', $member, ['roles' => $data['roles']]);

        return back()->with('success', 'Staff record updated.');
    }

    private function validated(Request $request, ?Staff $member = null): array
    {
        $request->merge(['staff_no' => \App\Support\StaffNumber::normalise($request->input('staff_no'))]);
        $data = $request->validate([
            'staff_no' => ['required', 'string', 'max:20', Rule::unique('staff')->ignore($member?->id),
                function ($attribute, $value, $fail) use ($member) {
                    // A number imported in an older format may stay as it is; new or changed numbers must follow SP/JP.
                    if ($value === $member?->staff_no) {
                        return;
                    }
                    if (! \App\Support\StaffNumber::isValid($value)) {
                        $fail('Use SP/ for senior staff or JP/ for junior staff, followed by the row number, e.g. SP/1011 or JP/1234.');
                    } elseif (\App\Support\StaffNumber::rowTaken($value, $member?->id)) {
                        $fail('Row number '.substr($value, 3).' is already used by another staff member.');
                    }
                }],
            'title' => ['nullable', 'string', 'max:20'],
            'surname' => ['required', 'string', 'max:60'],
            'first_name' => ['required', 'string', 'max:60'],
            'other_names' => ['nullable', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:191', Rule::unique('staff')->ignore($member?->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'cadre' => ['required', Rule::in(['academic', 'non_academic'])],
            'rank' => ['nullable', 'string', 'max:80'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'faculty_id' => ['nullable', 'exists:faculties,id'],
            'status' => ['required', Rule::in(['active', 'on_leave', 'retired', 'inactive'])],
            'roles' => ['array'],
            'roles.*' => [Rule::in(array_keys(config('university.roles')))],
        ]);

        // Only the super admin can grant or remove administrator roles; anyone else keeps them as they were.
        $data['roles'] = \App\Support\RoleGuard::filter($request->user('staff'), $member, $data['roles'] ?? []);

        $data['roles'] = array_values(array_unique($data['roles'] ?? []));

        return $data;
    }
}
