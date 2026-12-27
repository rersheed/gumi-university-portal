<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Distance learners can apply from anywhere, so applicants (and the students they become)
 * record a nationality and the country they live in. State and LGA of origin only apply to Nigerians.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['applicants', 'students'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('nationality', 60)->nullable()->after('date_of_birth');
                $t->string('country_of_residence', 60)->nullable()->after('nationality');
            });
        }
    }

    public function down(): void
    {
        foreach (['applicants', 'students'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['nationality', 'country_of_residence']);
            });
        }
    }
};
