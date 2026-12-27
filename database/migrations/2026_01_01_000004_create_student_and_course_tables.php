<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('matric_no', 30)->unique();
            $table->foreignId('applicant_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('surname', 60);
            $table->string('first_name', 60);
            $table->string('other_names', 60)->nullable();
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('phone', 20)->nullable();
            $table->string('password');
            $table->foreignId('programme_id')->constrained()->restrictOnDelete();
            $table->foreignId('entry_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->unsignedSmallInteger('entry_level')->default(100);
            $table->unsignedSmallInteger('current_level')->default(100);
            $table->enum('entry_mode', ['UTME', 'DE', 'PG', 'TRANSFER'])->default('UTME');
            $table->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lga_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('residency', ['indigene', 'non_indigene', 'foreign'])->default('indigene');
            $table->enum('status', ['active', 'deferred', 'suspended', 'withdrawn', 'graduated'])->default('active');
            $table->string('photo_path')->nullable();
            $table->string('signature_path')->nullable();
            $table->string('legacy_ref', 30)->nullable()->index()->comment('old tblstudents.studentid');
            $table->rememberToken();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();

            $table->index(['programme_id', 'current_level']);
        });

        Schema::create('student_profiles', function (Blueprint $table) {
            $table->foreignId('student_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('religion', 30)->nullable();
            $table->string('marital_status', 20)->nullable();
            $table->string('contact_address')->nullable();
            $table->string('permanent_address')->nullable();
            $table->string('nok_name', 120)->nullable();
            $table->string('nok_relationship', 40)->nullable();
            $table->string('nok_phone', 20)->nullable();
            $table->string('nok_address')->nullable();
            $table->string('sponsor_name', 120)->nullable();
            $table->string('sponsor_relationship', 40)->nullable();
            $table->string('sponsor_phone', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('session_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->unsignedSmallInteger('level');
            $table->enum('status', ['pending_fees', 'active', 'deferred'])->default('pending_fees');
            $table->timestamps();
            $table->unique(['student_id', 'session_id']);
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('code', 12)->unique();
            $table->string('title', 150);
            $table->unsignedTinyInteger('units');
            $table->unsignedSmallInteger('level');
            $table->unsignedTinyInteger('semester');
            $table->timestamps();
        });

        // The curriculum: which courses each programme takes, at which level and semester.
        Schema::create('programme_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('level');
            $table->unsignedTinyInteger('semester');
            $table->enum('status', ['C', 'R', 'E'])->default('C')->comment('Compulsory, Required, Elective');
            $table->unique(['programme_id', 'course_id']);
            $table->index(['programme_id', 'level', 'semester']);
        });

        Schema::create('course_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->unsignedSmallInteger('level');
            $table->boolean('is_carryover')->default(false);
            $table->timestamps();
            $table->unique(['student_id', 'course_id', 'session_id']);
            $table->index(['course_id', 'session_id']);
        });

        Schema::create('course_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->boolean('is_coordinator')->default(false);
            $table->timestamps();
            $table->unique(['course_id', 'session_id', 'staff_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_allocations');
        Schema::dropIfExists('course_registrations');
        Schema::dropIfExists('programme_courses');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('session_registrations');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('students');
    }
};
