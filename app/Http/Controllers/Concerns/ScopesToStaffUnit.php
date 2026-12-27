<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Department;
use App\Models\Staff;

trait ScopesToStaffUnit
{
    /**
     * Department IDs a staff member may act on, or null for "all departments".
     * Admin, Registry, Admissions, Bursary and Exams officers without a faculty see everything;
     * a Dean (or faculty exams officer) sees their faculty; an HOD sees their department.
     */
    protected function departmentScope(Staff $staff, array $universityWideRoles = ['registry', 'admissions', 'bursary', 'hr', 'ict']): ?array
    {
        $roles = $staff->roles ?? [];

        if ($staff->isAdministrator() || array_intersect($roles, $universityWideRoles)) {
            return null;
        }
        if (in_array('exams_officer', $roles, true) && ! $staff->faculty_id && ! $staff->department_id) {
            return null;
        }
        if (array_intersect($roles, ['dean', 'exams_officer']) && $staff->effectiveFacultyId()) {
            return Department::query()->where('faculty_id', $staff->effectiveFacultyId())->pluck('id')->all();
        }
        // Without a departmental role (HOD, Dean, Exams officer), access was given as a permission
        // by the super administrator and covers the whole institute.
        if (! array_intersect($roles, ['hod', 'dean', 'exams_officer'])) {
            return null;
        }

        return $staff->department_id ? [$staff->department_id] : [];
    }
}
