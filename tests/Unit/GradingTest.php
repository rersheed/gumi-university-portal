<?php

namespace Tests\Unit;

use App\Services\GpaCalculator;
use App\Services\GradingService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GradingTest extends TestCase
{
    public static function boundaries(): array
    {
        return [
            // DLI postgraduate scale: no D or E; 50 is the pass mark.
            [100, 'A', 5], [70, 'A', 5], [69.5, 'A', 5], [69.4, 'B', 4], [60, 'B', 4], [59, 'C', 3], [50, 'C', 3],
            [49.5, 'C', 3], [49.4, 'F', 0], [49, 'F', 0], [45, 'F', 0], [0, 'F', 0],
        ];
    }

    #[DataProvider('boundaries')]
    public function test_scores_map_to_the_dli_scale(float $total, string $grade, int $point): void
    {
        $result = (new GradingService(GradingService::DEFAULT_SCALE))->grade($total);

        $this->assertSame($grade, $result['grade']);
        $this->assertSame($point, $result['point']);
    }

    public function test_ca_and_exam_limits_are_enforced(): void
    {
        $g = new GradingService(GradingService::DEFAULT_SCALE);

        $this->assertSame(69.5, $g->total(25.5, 44));
        $this->expectException(InvalidArgumentException::class);
        $g->total(31, 50);
    }

    public function test_gpa_cgpa_and_carry_overs(): void
    {
        $c = new GpaCalculator;
        $sem1 = [
            ['code' => 'CSC101', 'units' => 3, 'point' => 5],
            ['code' => 'MTH101', 'units' => 3, 'point' => 4],
            ['code' => 'GST111', 'units' => 2, 'point' => 3],
            ['code' => 'PHY101', 'units' => 3, 'point' => 0],
        ];
        $sem2 = [
            ['code' => 'CSC102', 'units' => 3, 'point' => 4],
            ['code' => 'PHY101', 'units' => 3, 'point' => 3], // carry-over passed
        ];

        $this->assertSame(['tcr' => 11, 'tce' => 8, 'tgp' => 33, 'gpa' => 3.0], $c->summarise($sem1));
        $this->assertSame(3.17, $c->summarise([...$sem1, ...$sem2])['gpa']); // 54 / 17 = 3.176, truncated
        $this->assertSame(['PHY101'], $c->outstandingCarryovers($sem1));
        $this->assertSame([], $c->outstandingCarryovers([...$sem1, ...$sem2]));
    }

    public function test_gpa_is_truncated_not_rounded_across_class_boundaries(): void
    {
        $c = new GpaCalculator;
        $gpa = $c->summarise([['code' => 'A', 'units' => 499, 'point' => 4], ['code' => 'B', 'units' => 501, 'point' => 3]])['gpa'];

        $this->assertSame(3.49, $gpa);
        $this->assertSame(2.39, $c->summarise([['code' => 'A', 'units' => 39, 'point' => 3], ['code' => 'B', 'units' => 61, 'point' => 2]])['gpa']);

        // DLI: CGPA 2.40 is both the probation line and the graduation minimum.
        $this->assertSame('Pass', $c->degreeClass(2.40));
        $this->assertSame('Below the 2.40 minimum', $c->degreeClass(2.39));
        $this->assertSame('Probation', $c->standing(2.39, []));
        $this->assertSame('Good standing', $c->standing(2.40, []));
    }
}
