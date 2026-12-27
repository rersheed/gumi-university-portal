<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\CourseRegistration;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $student = $request->user('student')->load('programme.department.faculty');
        $session = $this->currentSession();
        $standing = $student->latestStanding();

        $registered = CourseRegistration::query()
            ->where('student_id', $student->id)
            ->where('session_id', $session->id)
            ->join('courses', 'courses.id', '=', 'course_registrations.course_id')
            ->selectRaw('course_registrations.semester, count(*) as courses, sum(courses.units) as units')
            ->groupBy('course_registrations.semester')
            ->get()
            ->keyBy('semester');

        $history = $student->semesterResults()
            ->with('session:id,name')
            ->get()
            ->sortBy(fn ($r) => $r->session->name.$r->semester)
            ->values()
            ->map(fn ($r) => ['label' => $r->session->name.' S'.$r->semester, 'gpa' => $r->gpa, 'cgpa' => $r->cgpa]);

        return Inertia::render('Student/Dashboard', [
            'student' => [
                'matric_no' => $student->matric_no,
                'matric_pending' => ! $student->hasMatricNumber(),
                'name' => $student->full_name,
                'first_name' => $student->first_name,
                'level' => $student->current_level,
                'status' => $student->status,
                'programme' => $student->programme->display_name,
                'department' => $student->programme->department->name,
                'faculty' => $student->programme->department->faculty->name,
                'photo_url' => $student->photo_path ? route('files.show', ['student-photo', $student->id]) : null,
            ],
            'feesPaid' => $student->hasPaidFeesFor($session),
            'registration' => [
                'open' => $session->registration_open,
                'semester' => $session->current_semester,
                'first' => $registered->get(1),
                'second' => $registered->get(2),
            ],
            'standing' => $standing ? [
                'cgpa' => $standing->cgpa,
                'remark' => $standing->remark,
                'carryovers' => $standing->carryovers ?? [],
                'ctce' => $standing->ctce,
            ] : null,
            'history' => $history,
            'announcements' => Announcement::for('students')->limit(4)->get(['id', 'title', 'body', 'published_at']),
        ]);
    }
}
