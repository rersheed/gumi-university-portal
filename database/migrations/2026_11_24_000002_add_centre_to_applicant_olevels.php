<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Each O'level sitting records the examination centre's name and number, alongside the exam number. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicant_olevels', function (Blueprint $table) {
            $table->string('centre_name', 150)->nullable()->after('exam_number');
            $table->string('centre_number', 20)->nullable()->after('centre_name');
        });
    }

    public function down(): void
    {
        Schema::table('applicant_olevels', function (Blueprint $table) {
            $table->dropColumn(['centre_name', 'centre_number']);
        });
    }
};
