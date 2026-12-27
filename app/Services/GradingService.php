<?php

namespace App\Services;

use App\Models\GradeScale;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Converts raw scores to grades on a sample five-point undergraduate scale:
 *
 *   70-100 A 5 | 60-69 B 4 | 50-59 C 3 | 45-49 D 2 | 40-44 E 1 | 0-39 F 0
 *
 * The pass mark is 40 (CA and exam together). The scale lives in the grade_scales table
 * so the university can adjust it, but these defaults are used if the table is empty.
 */
class GradingService
{
    public const DEFAULT_SCALE = [
        ['grade' => 'A', 'min_score' => 70, 'max_score' => 100, 'point' => 5, 'remark' => 'Excellent'],
        ['grade' => 'B', 'min_score' => 60, 'max_score' => 69, 'point' => 4, 'remark' => 'Very good'],
        ['grade' => 'C', 'min_score' => 50, 'max_score' => 59, 'point' => 3, 'remark' => 'Good'],
        ['grade' => 'D', 'min_score' => 45, 'max_score' => 49, 'point' => 2, 'remark' => 'Fair'],
        ['grade' => 'E', 'min_score' => 40, 'max_score' => 44, 'point' => 1, 'remark' => 'Pass'],
        ['grade' => 'F', 'min_score' => 0, 'max_score' => 39, 'point' => 0, 'remark' => 'Fail'],
    ];

    private ?Collection $scale = null;

    public function __construct(private ?array $overrideScale = null)
    {
    }

    public function scale(): Collection
    {
        if ($this->scale) {
            return $this->scale;
        }

        $rows = $this->overrideScale ?? rescue(
            fn () => GradeScale::query()->orderByDesc('min_score')->get()->toArray(),
            [],
            false
        );

        return $this->scale = collect($rows ?: self::DEFAULT_SCALE)
            ->map(fn ($r) => (array) $r)
            ->sortByDesc('min_score')
            ->values();
    }

    /** @return array{grade: string, point: int, remark: string} */
    public function grade(float $total): array
    {
        if ($total < 0 || $total > 100) {
            throw new InvalidArgumentException("Total score {$total} is outside 0-100.");
        }

        // Scores are rounded to the nearest whole mark before grading, so 69.5 earns an A.
        $rounded = (int) round($total, 0, PHP_ROUND_HALF_UP);

        foreach ($this->scale() as $band) {
            if ($rounded >= $band['min_score']) {
                return ['grade' => $band['grade'], 'point' => (int) $band['point'], 'remark' => $band['remark']];
            }
        }

        return ['grade' => 'F', 'point' => 0, 'remark' => 'Fail'];
    }

    public function isPass(int $point): bool
    {
        return $point > 0;
    }

    /** Validates CA and exam against configured maxima and returns the total. */
    public function total(?float $ca, ?float $exam): ?float
    {
        if ($ca === null && $exam === null) {
            return null;
        }

        $caMax = config('university.results.ca_max', 30);
        $examMax = config('university.results.exam_max', 70);

        if ($ca !== null && ($ca < 0 || $ca > $caMax)) {
            throw new InvalidArgumentException("CA must be between 0 and {$caMax}.");
        }
        if ($exam !== null && ($exam < 0 || $exam > $examMax)) {
            throw new InvalidArgumentException("Exam must be between 0 and {$examMax}.");
        }

        return round(($ca ?? 0) + ($exam ?? 0), 2);
    }
}
