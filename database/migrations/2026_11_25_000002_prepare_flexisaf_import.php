<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Room for records brought over from FlexiSAF SRMS (kasu:import-flexisaf).
 *
 * - import_keys remembers which local row each FlexiSAF record became, so re-running the import updates
 *   rather than duplicates (FlexiSAF codes clash between its databases: "001" is a different faculty in each).
 * - Course codes are no longer unique: FlexiSAF keeps old and CCMAS curricula side by side, so ACC101 can be
 *   two different courses. Codes stay unique within a department for courses created in the portal.
 * - Longer programme codes and matric numbers (SAGU/BMED/HUPHYSIO/25-26/0002 is 29 characters).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_keys', function (Blueprint $table) {
            $table->id();
            $table->string('source', 10);
            $table->string('entity', 20);
            $table->string('legacy_key', 120);
            $table->unsignedBigInteger('local_id');
            $table->unique(['source', 'entity', 'legacy_key']);
            $table->index(['entity', 'local_id']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropUnique(['code']);
        });
        Schema::table('courses', function (Blueprint $table) {
            $table->string('code', 20)->change();
            $table->index('code');
        });

        Schema::table('programmes', function (Blueprint $table) {
            $table->string('code', 30)->change();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('matric_no', 40)->change();
            $table->string('legacy_ref', 60)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_keys');
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['code']);
            $table->unique('code');
        });
    }
};
