<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_scales', function (Blueprint $table) {
            $table->id();
            $table->string('grade', 2)->unique();
            $table->unsignedTinyInteger('min_score');
            $table->unsignedTinyInteger('max_score');
            $table->unsignedTinyInteger('point');
            $table->string('remark', 30);
        });

        // One score sheet per course per session. It moves through an approval chain before results are visible.
        Schema::create('score_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->enum('status', ['draft', 'submitted', 'hod_approved', 'dean_approved', 'published', 'returned'])->default('draft');
            $table->foreignId('uploaded_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('hod_approved_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('hod_approved_at')->nullable();
            $table->foreignId('dean_approved_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('dean_approved_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->text('return_comment')->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'session_id']);
        });

        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('score_sheet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->unsignedTinyInteger('units');
            $table->decimal('ca', 5, 2)->nullable();
            $table->decimal('exam', 5, 2)->nullable();
            $table->decimal('total', 5, 2)->nullable();
            $table->string('grade', 2)->nullable();
            $table->unsignedTinyInteger('point')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'session_id', 'semester']);
        });

        // Computed when results are published, so transcripts and broadsheets never recalculate on the fly.
        Schema::create('semester_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->unsignedSmallInteger('level');
            $table->unsignedSmallInteger('tcr')->comment('total credit units registered');
            $table->unsignedSmallInteger('tce')->comment('total credit units earned (passed)');
            $table->unsignedSmallInteger('tgp')->comment('total grade points');
            $table->decimal('gpa', 4, 2);
            $table->unsignedSmallInteger('ctcr');
            $table->unsignedSmallInteger('ctce');
            $table->unsignedSmallInteger('ctgp');
            $table->decimal('cgpa', 4, 2);
            $table->string('remark', 40);
            $table->json('carryovers')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'session_id', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semester_results');
        Schema::dropIfExists('results');
        Schema::dropIfExists('score_sheets');
        Schema::dropIfExists('grade_scales');
    }
};
