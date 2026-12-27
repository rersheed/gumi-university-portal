<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Result;
use App\Models\Student;
use App\Services\GpaCalculator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ResultController extends Controller
{
    public function index(Request $request, GpaCalculator $gpa): Response
    {
        $student = $request->user('student')->load('programme');

        return Inertia::render('Student/Results', $this->data($student, $gpa));
    }

    public function statement(Request $request, GpaCalculator $gpa): Response
    {
        $student = $request->user('student')->load('programme.department.faculty');

        return Inertia::render('Shared/Transcript', [
            ...$this->data($student, $gpa),
            'title' => 'Statement of result',
            'unofficial' => true,
            'verifyUrl' => \App\Services\DocumentVerifier::url('statement', $student->id),
            'student' => [
                'name' => $student->full_name,
                'matric_no' => $student->matric_no,
                'programme' => $student->programme->display_name,
                'department' => $student->programme->department->name,
                'faculty' => $student->programme->department->faculty->name,
                'level' => $student->current_level,
            ],
            'printedAt' => now()->format('j M Y'),
        ]);
    }

    /** Published results grouped by session and semester, with that semester's GPA/CGPA. Shared by the Exams transcript. */
    public static function semestersFor(Student $student): array
    {
        $results = Result::query()
            ->where('results.student_id', $student->id)
            ->whereHas('scoreSheet', fn ($q) => $q->where('status', 'published'))
            ->with(['course:id,code,title', 'session:id,name'])
            ->get();

        $summaries = $student->semesterResults()->get()->keyBy(fn ($s) => $s->session_id.'-'.$s->semester);

        return $results
            ->groupBy(fn ($r) => $r->session->name.'#'.$r->semester)
            ->sortKeys()
            ->map(function ($rows) use ($summaries) {
                $first = $rows->first();
                $summary = $summaries->get($first->session_id.'-'.$first->semester);

                return [
                    'session' => $first->session->name,
                    'semester' => $first->semester,
                    'level' => $summary?->level,
                    'courses' => $rows->sortBy('course.code')->values()->map(fn ($r) => [
                        'code' => $r->course->code,
                        'title' => $r->course->title,
                        'units' => $r->units,
                        'ca' => $r->ca,
                        'exam' => $r->exam,
                        'total' => $r->total,
                        'grade' => $r->grade,
                        'point' => $r->point,
                    ]),
                    'summary' => $summary?->only(['tcr', 'tce', 'tgp', 'gpa', 'ctcr', 'ctce', 'ctgp', 'cgpa', 'remark', 'carryovers']),
                ];
            })
            ->values()
            ->all();
    }

    private function data(Student $student, GpaCalculator $gpa): array
    {
        $semesters = self::semestersFor($student);
        $latest = end($semesters) ?: null;
        $cgpa = $latest['summary']['cgpa'] ?? null;

        return [
            'semesters' => $semesters,
            'overall' => $cgpa === null ? null : [
                'cgpa' => $cgpa,
                'class' => $gpa->degreeClass($cgpa),
                'units' => $latest['summary']['ctce'],
                'remark' => $latest['summary']['remark'],
                'carryovers' => $latest['summary']['carryovers'] ?? [],
            ],
        ];
    }
}
