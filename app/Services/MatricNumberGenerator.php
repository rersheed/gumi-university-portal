<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Programme;
use App\Models\Student;

/**
 * Matric numbers look like SAGU/26/CSC/1007:
 * university prefix (config university.matric_prefix) / entry year / programme code / running number within that programme and year.
 * Call inside a database transaction so two students can never get the same number.
 */
class MatricNumberGenerator
{
    public function next(Programme $programme, AcademicSession $session): string
    {
        $year = substr($session->name, 2, 2); // "2025/2026" -> "25"
        $code = strtoupper($programme->code);
        $prefix = config('university.matric_prefix', 'SAGU')."/{$year}/{$code}/";

        $last = Student::query()
            ->where('matric_no', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('matric_no')
            ->map(fn ($m) => (int) substr($m, strlen($prefix)))
            ->max() ?? 1000;

        return $prefix.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * New students carry their application number until school fees are paid.
     * Issues the real matric number then; does nothing if the student already has one.
     */
    public function issueFor(Student $student): bool
    {
        if ($student->hasMatricNumber()) {
            return false;
        }

        $student->loadMissing(['programme', 'entrySession']);
        $provisional = $student->matric_no;
        $student->update(['matric_no' => $this->next($student->programme, $student->entrySession)]);
        \App\Models\AuditLog::record('student.matric_issued', $student, ['provisional_id' => $provisional, 'matric_no' => $student->matric_no]);
        app(Notifier::class)->matricIssued($student);

        return true;
    }
}
