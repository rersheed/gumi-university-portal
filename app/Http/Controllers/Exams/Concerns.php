<?php

namespace App\Http\Controllers\Exams;

use App\Http\Controllers\Concerns\ScopesToStaffUnit;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\CourseAllocation;
use App\Models\Staff;
use App\Support\RouteTokens;
use Illuminate\Http\Request;

trait Concerns
{
    use ScopesToStaffUnit;

    protected function sessionFrom(Request $request): AcademicSession
    {
        $value = $request->query('session');

        return $value === null || $value === ''
            ? $this->currentSession()
            : RouteTokens::findSession((string) $value);
    }

    protected function isAllocated(Staff $staff, Course $course, AcademicSession $session): bool
    {
        return CourseAllocation::query()
            ->where('staff_id', $staff->id)
            ->where('course_id', $course->id)
            ->where('session_id', $session->id)
            ->exists();
    }

    /** Lecturers on the course can edit; HODs, Deans and Exams officers over the course's department can view. */
    protected function canView(Staff $staff, Course $course, AcademicSession $session): bool
    {
        if ($this->isAllocated($staff, $course, $session)) {
            return true;
        }
        if (! $staff->hasAnyRole(['hod', 'dean', 'exams_officer'])) {
            return false;
        }
        $depts = $this->departmentScope($staff, []);

        return $depts === null || in_array((int) $course->department_id, array_map('intval', $depts), true);
    }
}
