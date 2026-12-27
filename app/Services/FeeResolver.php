<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Applicant;
use App\Models\FeeSchedule;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * Works out what a student or applicant owes.
 *
 * A fee schedule row can be narrowed by level type, faculty, programme, level, residency
 * and new/returning. For each fee item, the matching row with the most filters set wins,
 * so "Tuition, all UG = 60,000" can be overridden by "Tuition, Medicine 100L = 150,000".
 */
class FeeResolver
{
    /** @return Collection<int, array{fee_item_id: int, description: string, amount: float}> */
    public function forStudent(Student $student, AcademicSession $session, string $purpose = 'school_fees'): Collection
    {
        $student->loadMissing('programme.department');
        $programme = $student->programme;

        $facts = [
            'level_type' => $programme->level_type,
            'faculty_id' => $programme->department->faculty_id,
            'programme_id' => $programme->id,
            'level' => $student->current_level,
            'residency' => $student->residency,
            'student_type' => $student->isNewIn($session) ? 'new' : 'returning',
        ];

        return $this->resolve($session, $purpose, $facts);
    }

    public function forApplicant(Applicant $applicant, string $purpose): Collection
    {
        $applicant->loadMissing(['session', 'admittedProgramme.department', 'programme.department']);
        $programme = $applicant->admittedProgramme ?? $applicant->programme;

        $facts = [
            'level_type' => $applicant->entry_mode === 'PG' ? 'PG' : 'UG',
            'faculty_id' => $programme?->department?->faculty_id,
            'programme_id' => $programme?->id,
            'level' => null,
            'residency' => null,
            'student_type' => 'new',
        ];

        return $this->resolve($applicant->session, $purpose, $facts);
    }

    /**
     * What someone thinking of applying would pay for a programme: entry level, new student,
     * and the given residency (null matches only rules that do not depend on residency).
     */
    public function forProspective(\App\Models\Programme $programme, AcademicSession $session, string $purpose, ?string $residency): Collection
    {
        $programme->loadMissing('department');

        $facts = [
            'level_type' => $programme->level_type,
            'faculty_id' => $programme->department?->faculty_id,
            'programme_id' => $programme->id,
            'level' => $programme->entryLevel($programme->publicEntryModes()[0] ?? null),
            'residency' => $residency,
            'student_type' => 'new',
        ];

        return $this->resolve($session, $purpose, $facts);
    }

    private function resolve(AcademicSession $session, string $purpose, array $facts): Collection
    {
        $filters = array_keys($facts);

        return FeeSchedule::query()
            ->with('feeItem')
            ->where('session_id', $session->id)
            ->where('is_active', true)
            ->whereHas('feeItem', fn ($q) => $q->where('purpose', $purpose))
            ->get()
            ->filter(function (FeeSchedule $row) use ($facts) {
                foreach ($facts as $column => $value) {
                    if ($row->{$column} !== null && (string) $row->{$column} !== (string) $value) {
                        return false;
                    }
                }

                return true;
            })
            ->groupBy('fee_item_id')
            // The rule with the most filters wins; between equally specific rules, programme beats faculty beats the rest.
            ->map(fn (Collection $rows) => $rows->sortByDesc(
                fn ($row) => collect($filters)->filter(fn ($c) => $row->{$c} !== null)->count() * 10
                    + ($row->programme_id !== null ? 3 : ($row->faculty_id !== null ? 2 : 0))
            )->first())
            ->values()
            ->map(fn (FeeSchedule $row) => [
                'fee_item_id' => $row->fee_item_id,
                'description' => $row->feeItem->name,
                'amount' => (float) $row->amount,
            ]);
    }
}
