<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\FeeItem;
use App\Models\FeeSchedule;
use Illuminate\Database\Seeder;

/**
 * SAMPLE amounts only. The university has not announced any fee.
 * The Bursary sets the real ones under Staff portal > Fee rules.
 */
class FeeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['APP', 'Application form', 'application'],
            ['ACC', 'Acceptance fee', 'acceptance'],
            ['TUI', 'Tuition', 'school_fees'],
            ['REG', 'Registration', 'school_fees'],
            ['ICT', 'ICT and portal', 'school_fees'],
            ['CMT', 'Laboratory and practicals', 'school_fees'],
            ['LIB', 'Library', 'school_fees'],
            ['EXM', 'Examination', 'school_fees'],
            ['MAT', 'Matriculation and ID card', 'school_fees'],
            ['VER', 'Result verification', 'verification'],
        ];
        foreach ($items as [$code, $name, $purpose]) {
            FeeItem::updateOrCreate(['code' => $code], ['name' => $name, 'purpose' => $purpose]);
        }

        $id = FeeItem::pluck('id', 'code');

        foreach (AcademicSession::all() as $session) {
            $rules = [
                ['APP', [], 2000],
                ['ACC', [], 20000],
                ['TUI', ['residency' => 'indigene'], 200000],
                ['TUI', ['residency' => 'non_indigene'], 200000],
                ['TUI', ['residency' => 'foreign'], 350000],
                ['REG', [], 5000],
                ['ICT', [], 15000],
                ['CMT', [], 20000],
                ['LIB', [], 5000],
                ['EXM', [], 10000],
                ['MAT', ['student_type' => 'new'], 5000],
                ['VER', [], 3000],
            ];

            foreach ($rules as [$code, $filters, $amount]) {
                FeeSchedule::updateOrCreate(
                    array_merge(
                        ['fee_item_id' => $id[$code], 'session_id' => $session->id, 'level_type' => null, 'faculty_id' => null,
                            'programme_id' => null, 'level' => null, 'residency' => null, 'student_type' => null],
                        $filters
                    ),
                    ['amount' => $amount, 'is_active' => true]
                );
            }
        }
    }
}
