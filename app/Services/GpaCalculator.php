<?php

namespace App\Services;

/**
 * Pure GPA/CGPA arithmetic on the 5.0 scale. No database access, so it is easy to test.
 *
 * Each course attempt is ['code' => 'CSC101', 'units' => 3, 'point' => 4].
 */
class GpaCalculator
{
    /**
     * @param  array<int, array{code: string, units: int, point: int}>  $attempts
     * @return array{tcr: int, tce: int, tgp: int, gpa: float}
     */
    public function summarise(array $attempts): array
    {
        $tcr = 0;
        $tce = 0;
        $tgp = 0;

        foreach ($attempts as $a) {
            $units = (int) $a['units'];
            $point = (int) $a['point'];
            $tcr += $units;
            $tgp += $units * $point;
            if ($point > 0) {
                $tce += $units;
            }
        }

        return [
            'tcr' => $tcr,
            'tce' => $tce,
            'tgp' => $tgp,
            'gpa' => $tcr > 0 ? $this->truncate($tgp / $tcr) : 0.0,
        ];
    }

    /**
     * Courses failed and not yet passed in a later attempt.
     *
     * @param  array<int, array{code: string, units: int, point: int}>  $attemptsInOrder  oldest first
     * @return string[]
     */
    public function outstandingCarryovers(array $attemptsInOrder): array
    {
        $latest = [];
        foreach ($attemptsInOrder as $a) {
            $latest[$a['code']] = (int) $a['point'];
        }

        return array_keys(array_filter($latest, fn ($p) => $p === 0));
    }

    public function degreeClass(float $cgpa): string
    {
        foreach (config('university.results.classes', []) as $band) {
            if ($cgpa >= $band['min']) {
                return $band['label'];
            }
        }

        return 'Fail';
    }

    public function standing(float $cgpa, array $carryovers): string
    {
        if ($cgpa < config('university.results.probation_below', 1.00)) {
            return 'Probation';
        }

        return $carryovers ? 'Carry over' : 'Good standing';
    }

    /**
     * Nigerian transcripts usually truncate (not round) GPA to two decimals,
     * so 3.499 shows as 3.49 and never crosses a class boundary by rounding.
     */
    private function truncate(float $value): float
    {
        return floor($value * 100 + 1e-9) / 100;
    }
}
