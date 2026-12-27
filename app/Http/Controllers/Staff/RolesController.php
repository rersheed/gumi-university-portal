<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Support\RoleGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Roles and access (super administrator by default): every staff member's roles, plus any Staff portal
 * permission given to them individually, e.g. a screening officer who may only verify O'level uploads.
 */
class RolesController extends Controller
{
    public function index(Request $request): Response
    {
        $role = $request->query('role');
        $permission = $request->query('permission');
        $rolesWith = fn (string $p) => collect(config('university.role_permissions'))->filter(fn ($list) => in_array($p, $list, true))->keys()
            ->push('super_admin')->when(! in_array($p, config('university.super_admin_permissions'), true), fn ($c) => $c->push('admin'))->all();

        $staff = Staff::query()
            ->with('department:id,name')
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('staff_no', 'like', "%{$s}%")->orWhere('surname', 'like', "%{$s}%")
                ->orWhere('first_name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->when($role, fn ($q, $r) => $q->whereJsonContains('roles', $r))
            ->when($permission, fn ($q, $p) => $q->where(function ($w) use ($p, $rolesWith) {
                $w->whereJsonContains('permissions', $p);
                foreach ($rolesWith($p) as $r) {
                    $w->orWhereJsonContains('roles', $r);
                }
            }))
            ->orderBy('surname')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Staff $s) => [
                'id' => $s->id,
                'staff_no' => $s->staff_no,
                'name' => trim($s->title.' '.$s->full_name),
                'unit' => $s->department?->name,
                'rank' => $s->rank,
                'status' => $s->status,
                'roles' => $s->roles ?? [],
                'permissions' => array_values(array_intersect($s->permissions ?? [], Staff::allPermissions())),
                'from_roles' => $s->rolePermissions(),
                'is_me' => $s->id === $request->user('staff')->id,
            ]);

        $counts = collect(array_keys(config('university.roles')))->mapWithKeys(fn ($r) => [
            $r => Staff::query()->whereJsonContains('roles', $r)->count(),
        ]);

        return Inertia::render('Staff/Roles', [
            'staff' => $staff,
            'roles' => collect(config('university.roles'))->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
                'description' => config("university.role_descriptions.{$key}"),
                'count' => $counts[$key] ?? 0,
                'permissions' => match ($key) {
                    'super_admin' => Staff::allPermissions(),
                    'admin' => array_values(array_diff(Staff::allPermissions(), config('university.super_admin_permissions'))),
                    default => config("university.role_permissions.{$key}", []),
                },
            ])->values(),
            'permissionGroups' => collect(config('university.permissions'))->map(fn ($list, $group) => [
                'group' => $group,
                'permissions' => collect($list)->map(fn ($p, $key) => ['key' => $key, 'label' => $p[0], 'description' => $p[1], 'super_only' => in_array($key, config('university.super_admin_permissions'), true)])->values(),
            ])->values(),
            'canGrantSuperOnly' => $request->user('staff')->isSuperAdmin(),
            'filters' => $request->only(['search', 'role', 'permission']),
        ]);
    }

    public function update(Request $request, Staff $member): RedirectResponse
    {
        $actor = $request->user('staff');
        $data = $request->validate([
            'roles' => ['present', 'array'],
            'roles.*' => [Rule::in(array_keys(config('university.roles')))],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [Rule::in(Staff::allPermissions())],
            'status' => ['required', Rule::in(['active', 'on_leave', 'retired', 'inactive'])],
        ]);

        $roles = RoleGuard::filter($actor, $member, $data['roles']);
        $permissions = array_values(array_unique($data['permissions'] ?? ($member->permissions ?? [])));
        // Only a super administrator hands out the super-administrator permissions; others keep what the member had.
        if (! $actor->isSuperAdmin()) {
            $superOnly = config('university.super_admin_permissions');
            $permissions = array_values(array_unique([...array_diff($permissions, $superOnly), ...array_intersect($member->permissions ?? [], $superOnly)]));
        }

        // Never lock the university out: keep at least one active super admin, and don't demote yourself.
        if ($member->id === $actor->id && $actor->isSuperAdmin() && ! in_array('super_admin', $roles, true)) {
            return back()->with('error', 'You cannot remove your own super administrator role. Ask another super administrator.');
        }
        $otherSupers = Staff::query()->whereJsonContains('roles', 'super_admin')->where('status', 'active')->where('id', '!=', $member->id)->count();
        if ($member->isSuperAdmin() && (! in_array('super_admin', $roles, true) || $data['status'] !== 'active') && $otherSupers === 0) {
            return back()->with('error', 'This is the only active super administrator. Make someone else super administrator first.');
        }

        $before = ['roles' => $member->roles ?? [], 'permissions' => $member->permissions ?? []];
        $member->update(['roles' => $roles, 'permissions' => $permissions, 'status' => $data['status']]);
        AuditLog::record('staff.access_changed', $member, ['before' => $before, 'after' => ['roles' => $roles, 'permissions' => $permissions], 'status' => $data['status']]);

        return back()->with('success', "Access updated for {$member->full_name}.");
    }
}
