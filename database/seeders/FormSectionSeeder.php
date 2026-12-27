<?php

namespace Database\Seeders;

use App\Models\ApplicationSection;
use Illuminate\Database\Seeder;

/** Starting choices for the optional form sections. Never overwrites what the admin has set. */
class FormSectionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['PG', 'referees', 'required', 2],
            ['PG', 'alevels', 'off', null],
            ['PG', 'proposal', 'optional', null],
            ['DE', 'alevels', 'required', null],
        ] as [$level, $section, $mode, $count]) {
            ApplicationSection::firstOrCreate(['entry_mode' => $level, 'section' => $section], ['mode' => $mode, 'count' => $count]);
        }
    }
}
