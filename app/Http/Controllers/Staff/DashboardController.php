<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\ScopesToStaffUnit;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Applicant;
use App\Models\CourseAllocation;
use App\Models\Invoice;
use App\Models\LeaveRequest;
use App\Models\ScoreSheet;
use App\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    use ScopesToStaffUnit;

    public function index(Request $request): Response
    {
        $staff = $request->user('staff')->load('department.faculty');
        $session = $this->currentSession();
        $depts = $this->departmentScope($staff);

        $inScope = fn ($q) => $depts === null ? $q : $q->whereHas('programme', fn ($p) => $p->whereIn('department_id', $depts));

        $tiles = [];

        if ($staff->hasPermission('students.view')) {
            $tiles[] = ['label' => 'Active students', 'value' => $inScope(Student::query()->where('status', 'active'))->count(), 'href' => '/staff/students'];
        }
        if ($staff->hasAnyPermission(['admissions.view', 'screen.olevel', 'screen.qualifications', 'screen.other', 'admissions.decide'])) {
            $tiles[] = [
                'label' => 'Applications awaiting screening',
                'value' => $inScope(Applicant::query()->where('session_id', $session->id)->whereIn('status', ['submitted', 'under_review']))->count(),
                'href' => '/staff/admissions',
            ];
        }
        if ($staff->hasPermission('payments.manage')) {
            $tiles[] = [
                'label' => "Fees collected, {$session->name}",
                'value' => Invoice::query()->where('session_id', $session->id)->where('status', 'paid')->sum('amount'),
                'money' => true,
                'href' => '/staff/payments',
            ];
        }
        if ($staff->hasAnyPermission(['leave.approve', 'leave.approve_all'])) {
            $tiles[] = ['label' => 'Leave requests to review', 'value' => LeaveRequest::query()->where('status', 'pending')->when(! $staff->hasPermission('leave.approve_all'), fn ($q) => $q->whereHas('staff', fn ($s) => $s->where('department_id', $staff->department_id)))->count(), 'href' => '/staff/leave/approvals'];
        }

        $myCourses = CourseAllocation::query()
            ->where('staff_id', $staff->id)
            ->where('session_id', $session->id)
            ->with('course:id,code,title,units,semester')
            ->get()
            ->map(function ($a) use ($session) {
                $sheet = ScoreSheet::query()->where('course_id', $a->course_id)->where('session_id', $session->id)->first();

                return [
                    'id' => $a->course->id,
                    'code' => $a->course->code,
                    'title' => $a->course->title,
                    'semester' => $a->course->semester,
                    'students' => $a->course->registrations()->where('session_id', $session->id)->count(),
                    'sheet_status' => $sheet?->status_label ?? 'Not started',
                ];
            });

        return Inertia::render('Staff/Dashboard', [
            'staff' => [
                'name' => trim($staff->title.' '.$staff->full_name),
                'first_name' => $staff->first_name,
                'rank' => $staff->rank,
                'unit' => $staff->department?->name ?? $staff->faculty?->name,
                'roles' => collect($staff->roles ?? [])->map(fn ($r) => config("university.roles.{$r}", $r))->values(),
            ],
            'tiles' => $tiles,
            'myCourses' => $myCourses,
            'leave' => $staff->leaveRequests()->limit(3)->get(['id', 'type', 'starts_on', 'ends_on', 'status']),
            'announcements' => Announcement::for('staff')->limit(4)->get(['id', 'title', 'body', 'published_at']),
        ]);
    }
}
