<?php

namespace App\Services;

use App\Models\Result;
use App\Models\SemesterResult;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds a student's semester_results rows from their published course results.
 * Run whenever a score sheet is published. Every semester is recomputed in order,
 * so a late-published course correctly updates every later CGPA.
 */
class ResultComputationService
{
    public function __construct(private GpaCalculator $gpa)
    {
    }

    public function recomputeForStudent(Student $student): void
    {
        $results = Result::query()
            ->where('results.student_id', $student->id)
            ->whereNotNull('results.grade')
            ->join('score_sheets', 'score_sheets.id', '=', 'results.score_sheet_id')
            ->where('score_sheets.status', 'published')
            ->join('academic_sessions', 'academic_sessions.id', '=', 'results.session_id')
            ->join('courses', 'courses.id', '=', 'results.course_id')
            ->join('course_registrations', 'course_registrations.id', '=', 'results.course_registration_id')
            ->orderBy('academic_sessions.name')
            ->orderBy('results.semester')
            ->get([
                'results.session_id', 'results.semester', 'results.units', 'results.point',
                'courses.code', 'academic_sessions.name as session_name', 'course_registrations.level',
            ]);

        $groups = $results->groupBy(fn ($r) => $r->session_name.'#'.$r->semester);

        DB::transaction(function () use ($student, $groups) {
            $cumulative = [];
            $keep = [];

            foreach ($groups as $rows) {
                $attempts = $rows->map(fn ($r) => ['code' => $r->code, 'units' => $r->units, 'point' => $r->point])->all();
                $cumulative = array_merge($cumulative, $attempts);

                $sem = $this->gpa->summarise($attempts);
                $cum = $this->gpa->summarise($cumulative);
                $carry = $this->gpa->outstandingCarryovers($cumulative);
                $first = $rows->first();

                $row = SemesterResult::updateOrCreate(
                    ['student_id' => $student->id, 'session_id' => $first->session_id, 'semester' => $first->semester],
                    [
                        'level' => (int) $rows->max('level'),
                        'tcr' => $sem['tcr'], 'tce' => $sem['tce'], 'tgp' => $sem['tgp'], 'gpa' => $sem['gpa'],
                        'ctcr' => $cum['tcr'], 'ctce' => $cum['tce'], 'ctgp' => $cum['tgp'], 'cgpa' => $cum['gpa'],
                        'remark' => $this->gpa->standing($cum['gpa'], $carry),
                        'carryovers' => $carry,
                    ]
                );
                $keep[] = $row->id;
            }

            // Drop rows for semesters that no longer have published results (e.g. a sheet was unpublished).
            SemesterResult::query()->where('student_id', $student->id)->whereNotIn('id', $keep ?: [0])->delete();
        });
    }

    /** Course codes the student still owes, used to pre-select carryovers at course registration. */
    public function outstandingCarryoverCodes(Student $student): array
    {
        return $student->latestStanding()?->carryovers ?? [];
    }
}
