<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Result;
use App\Models\ScoreSheet;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The result workflow:  draft -> submitted -> hod_approved -> dean_approved -> published
 * Any reviewer can return a sheet to the lecturer with a comment; it then becomes editable again.
 */
class ScoreSheetService
{
    public function __construct(
        private GradingService $grading,
        private ResultComputationService $computation,
    ) {
    }

    public function forCourse(Course $course, AcademicSession $session): ScoreSheet
    {
        return ScoreSheet::firstOrCreate(
            ['course_id' => $course->id, 'session_id' => $session->id],
            ['semester' => $course->semester, 'status' => 'draft']
        );
    }

    /**
     * Saves scores for registered students.
     *
     * @param  array<int, array{ca: ?float, exam: ?float}>  $scores  keyed by course_registration_id
     */
    public function saveScores(ScoreSheet $sheet, array $scores, Staff $staff): int
    {
        if (! $sheet->isEditable()) {
            throw ValidationException::withMessages(['scores' => 'This score sheet has been submitted and can no longer be edited.']);
        }

        $registrations = CourseRegistration::query()
            ->with('course')
            ->where('course_id', $sheet->course_id)
            ->where('session_id', $sheet->session_id)
            ->whereIn('id', array_keys($scores))
            ->get()
            ->keyBy('id');

        $errors = [];
        $saved = 0;

        DB::transaction(function () use ($sheet, $scores, $registrations, &$errors, &$saved, $staff) {
            foreach ($scores as $regId => $row) {
                $reg = $registrations->get($regId);
                if (! $reg) {
                    continue;
                }

                $ca = $this->toNumber($row['ca'] ?? null);
                $exam = $this->toNumber($row['exam'] ?? null);

                try {
                    $total = $this->grading->total($ca, $exam);
                } catch (InvalidArgumentException $e) {
                    $errors["scores.{$regId}"] = $e->getMessage();

                    continue;
                }

                $graded = $total === null ? ['grade' => null, 'point' => null] : $this->grading->grade($total);

                Result::updateOrCreate(
                    ['course_registration_id' => $reg->id],
                    [
                        'score_sheet_id' => $sheet->id,
                        'student_id' => $reg->student_id,
                        'course_id' => $reg->course_id,
                        'session_id' => $reg->session_id,
                        'semester' => $reg->semester,
                        'units' => $reg->course->units,
                        'ca' => $ca,
                        'exam' => $exam,
                        'total' => $total,
                        'grade' => $graded['grade'],
                        'point' => $graded['point'],
                    ]
                );
                $saved++;
            }

            $sheet->update(['uploaded_by' => $staff->id]);
        });

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $saved;
    }

    public function submit(ScoreSheet $sheet, Staff $staff): void
    {
        if (! $sheet->isEditable()) {
            throw ValidationException::withMessages(['sheet' => 'This sheet has already been submitted.']);
        }

        $registered = CourseRegistration::query()->where('course_id', $sheet->course_id)->where('session_id', $sheet->session_id)->count();
        $graded = $sheet->results()->whereNotNull('grade')->count();

        if ($registered === 0) {
            throw ValidationException::withMessages(['sheet' => 'No students are registered for this course.']);
        }
        if ($graded < $registered) {
            $missing = $registered - $graded;
            throw ValidationException::withMessages(['sheet' => "Enter scores for all students before submitting. {$missing} still have no score; enter 0 for absent students."]);
        }

        $sheet->update(['status' => 'submitted', 'submitted_at' => now(), 'uploaded_by' => $staff->id, 'return_comment' => null]);
        AuditLog::record('scoresheet.submitted', $sheet);
    }

    public function approve(ScoreSheet $sheet, Staff $staff): void
    {
        $next = match ($sheet->status) {
            'submitted' => ['status' => 'hod_approved', 'hod_approved_by' => $staff->id, 'hod_approved_at' => now()],
            'hod_approved' => ['status' => 'dean_approved', 'dean_approved_by' => $staff->id, 'dean_approved_at' => now()],
            default => throw ValidationException::withMessages(['sheet' => 'This sheet is not waiting for approval.']),
        };

        $sheet->update($next);
        AuditLog::record("scoresheet.{$next['status']}", $sheet);
    }

    public function returnToLecturer(ScoreSheet $sheet, Staff $staff, string $comment): void
    {
        if (in_array($sheet->status, ['draft', 'returned'], true)) {
            throw ValidationException::withMessages(['sheet' => 'This sheet is already with the lecturer.']);
        }

        $wasPublished = $sheet->status === 'published';

        $sheet->update([
            'status' => 'returned',
            'return_comment' => $comment,
            'hod_approved_by' => null, 'hod_approved_at' => null,
            'dean_approved_by' => null, 'dean_approved_at' => null,
            'published_by' => null, 'published_at' => null,
        ]);
        AuditLog::record('scoresheet.returned', $sheet, ['comment' => $comment]);

        if ($wasPublished) {
            $this->recomputeStudentsOf($sheet);
        }
    }

    public function publish(ScoreSheet $sheet, Staff $staff): void
    {
        if ($sheet->status !== 'dean_approved') {
            throw ValidationException::withMessages(['sheet' => 'Only sheets approved by the Dean can be published.']);
        }

        $sheet->update(['status' => 'published', 'published_by' => $staff->id, 'published_at' => now()]);
        AuditLog::record('scoresheet.published', $sheet);

        $this->recomputeStudentsOf($sheet);
    }

    private function recomputeStudentsOf(ScoreSheet $sheet): void
    {
        Student::query()
            ->whereIn('id', $sheet->results()->pluck('student_id'))
            ->each(fn (Student $s) => $this->computation->recomputeForStudent($s));
    }

    private function toNumber(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_numeric($value)) {
            throw ValidationException::withMessages(['scores' => "\"{$value}\" is not a number."]);
        }

        return (float) $value;
    }
}
