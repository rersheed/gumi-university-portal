<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Diploma, continuing education and remedial are not UTME, DE or PG.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE applicants MODIFY entry_mode VARCHAR(20) NOT NULL DEFAULT 'UTME'");
            DB::statement("ALTER TABLE students MODIFY entry_mode VARCHAR(20) NOT NULL DEFAULT 'UTME'");
        }

        Schema::create('admission_schools', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->string('slug', 40)->unique();
            $table->string('name', 150);
            $table->string('audience', 180);
            $table->text('summary');
            $table->json('entry_modes');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('admission_windows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->foreignId('admission_school_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_open')->default(false);
            $table->date('opens_on')->nullable();
            $table->date('closes_on')->nullable();
            $table->unique(['session_id', 'admission_school_id']);
        });

        Schema::table('applicants', function (Blueprint $table) {
            $table->foreignId('admission_school_id')->nullable()->after('session_id')->constrained('admission_schools')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admission_school_id');
        });
        Schema::dropIfExists('admission_windows');
        Schema::dropIfExists('admission_schools');
    }
};
