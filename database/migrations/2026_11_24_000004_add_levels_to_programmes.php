<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Each programme lists its own levels (e.g. MBA: 700, 800), set by the admin under Setup > Programmes.
 * Existing programmes get the levels they already used: PG 700-800, UG 100 up to its duration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programmes', function (Blueprint $table) {
            $table->json('levels')->nullable()->after('duration_years');
        });

        foreach (DB::table('programmes')->get(['id', 'level_type', 'duration_years']) as $p) {
            $levels = $p->level_type === 'PG'
                ? [700, 800]
                : array_map(fn ($y) => $y * 100, range(1, max(1, min(9, (int) $p->duration_years))));
            DB::table('programmes')->where('id', $p->id)->update(['levels' => json_encode($levels)]);
        }
    }

    public function down(): void
    {
        Schema::table('programmes', function (Blueprint $table) {
            $table->dropColumn('levels');
        });
    }
};
