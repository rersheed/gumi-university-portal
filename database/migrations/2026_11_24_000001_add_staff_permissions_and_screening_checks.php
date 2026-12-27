<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff can be given individual permissions on top of their roles, and screening is split into
 * separate checks (O'level, A-level/degree, other uploads, programme, admission), so the stage
 * column holds any check name instead of three fixed values.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->json('permissions')->nullable()->after('roles');
        });

        Schema::table('screening_reviews', function (Blueprint $table) {
            $table->string('stage', 30)->change();
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropColumn('permissions');
        });
    }
};
