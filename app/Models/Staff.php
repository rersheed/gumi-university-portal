<?php

namespace App\Models;

use App\Models\Concerns\HasPersonName;
use App\Models\Concerns\SendsPortalPasswordReset;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Staff extends Authenticatable
{
    use HasPersonName, Notifiable, SendsPortalPasswordReset;

    protected $table = 'staff';

    protected $attributes = ['status' => 'active', 'cadre' => 'academic'];

    protected $fillable = [
        'staff_no', 'title', 'surname', 'first_name', 'other_names', 'email', 'phone',
        'password', 'gender', 'date_of_birth', 'department_id', 'faculty_id', 'cadre',
        'rank', 'roles', 'permissions', 'first_appointed_on', 'status', 'photo_path', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $appends = ['full_name', 'initials', 'category'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'roles' => 'array',
            'permissions' => 'array',
            'date_of_birth' => 'date',
            'first_appointed_on' => 'date',
            'last_login_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function unitAssignments(): HasMany
    {
        return $this->hasMany(UnitAssignment::class);
    }

    /** Null means every application form. An empty list means none. */
    public function formUnitIds(): ?array
    {
        if ($this->hasPermission('forms.manage') || $this->holdsDutyOn('DAD', ['director', 'ict'])) {
            return null;
        }

        $held = $this->unitAssignments()->whereIn('duty', ['director', 'ict'])->pluck('admission_school_id');
        if ($held->isEmpty()) {
            return [];
        }

        $children = AdmissionSchool::query()->whereIn('parent_id', $held)->pluck('id');

        return $held->merge($children)->unique()->values()->all();
    }

    public function canManageForms(): bool
    {
        $ids = $this->formUnitIds();

        return $ids === null || AdmissionSchool::query()->applicationForms()->whereIn('id', $ids)->exists();
    }

    /** Null means every payment. An empty list means none. */
    public function paymentUnitIds(): ?array
    {
        if ($this->hasPermission('payments.manage')) {
            return null;
        }

        $held = $this->unitAssignments()->where('duty', 'bursary')->pluck('admission_school_id');
        if ($held->isEmpty()) {
            return [];
        }

        $children = AdmissionSchool::query()->whereIn('parent_id', $held)->pluck('id');

        return $held->merge($children)->unique()->values()->all();
    }

    public function canManagePayments(): bool
    {
        $ids = $this->paymentUnitIds();

        return $ids === null || $ids !== [];
    }

    private function holdsDutyOn(string $code, array $duties): bool
    {
        return $this->unitAssignments()
            ->whereIn('duty', $duties)
            ->whereHas('unit', fn ($q) => $q->where('code', $code))
            ->exists();
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(StaffQualification::class)->orderByDesc('year_obtained');
    }

    public function publications(): HasMany
    {
        return $this->hasMany(StaffPublication::class)->orderByDesc('year');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class)->latest();
    }

    public function allocatedCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_allocations')
            ->withPivot(['session_id', 'is_coordinator'])
            ->withTimestamps();
    }

    /**
     * Super admins pass every check. Admins pass every check except super-admin-only ones.
     */
    public function hasRole(string $role): bool
    {
        $mine = $this->roles ?? [];

        if (in_array('super_admin', $mine, true)) {
            return true;
        }
        if ($role === 'super_admin') {
            return false;
        }

        return in_array($role, $mine, true) || in_array('admin', $mine, true);
    }

    /** "Senior staff" (SP/...) or "Junior staff" (JP/...), from the staff number. */
    public function getCategoryAttribute(): ?string
    {
        return \App\Support\StaffNumber::category($this->staff_no);
    }

    public function isSuperAdmin(): bool
    {
        return in_array('super_admin', $this->roles ?? [], true);
    }

    /** Admin or super admin: sees the whole university, not one department. */
    public function isAdministrator(): bool
    {
        return (bool) array_intersect(['admin', 'super_admin'], $this->roles ?? []);
    }

    /** Every permission key in config('university.permissions'). */
    public static function allPermissions(): array
    {
        return collect(config('university.permissions'))->flatMap(fn ($group) => array_keys($group))->values()->all();
    }

    /** Permissions that come with this member's roles (before any granted individually). */
    public function rolePermissions(): array
    {
        $roles = $this->roles ?? [];
        if (in_array('super_admin', $roles, true)) {
            return self::allPermissions();
        }
        if (in_array('admin', $roles, true)) {
            return array_values(array_diff(self::allPermissions(), config('university.super_admin_permissions', [])));
        }

        return collect($roles)->flatMap(fn ($r) => config("university.role_permissions.{$r}", []))->unique()->values()->all();
    }

    /** What this member can do in the Staff portal: their roles' permissions plus any granted individually. */
    public function effectivePermissions(): array
    {
        $granted = array_intersect($this->permissions ?? [], self::allPermissions());
        if (! $this->isSuperAdmin()) {
            $granted = array_diff($granted, config('university.super_admin_permissions', []));
        }

        return array_values(array_unique([...$this->rolePermissions(), ...$granted]));
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->effectivePermissions(), true);
    }

    public function hasAnyPermission(array $permissions): bool
    {
        return (bool) array_intersect($permissions, $this->effectivePermissions());
    }

    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    /** The faculty this staff member answers for: their own, or their department's. */
    public function effectiveFacultyId(): ?int
    {
        return $this->faculty_id ?? $this->department?->faculty_id;
    }
}
