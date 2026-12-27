<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->string('application_no', 20)->unique();
            $table->foreignId('session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->enum('entry_mode', ['UTME', 'DE', 'PG'])->default('UTME');
            $table->string('jamb_no', 20)->nullable()->unique();
            $table->string('surname', 60);
            $table->string('first_name', 60);
            $table->string('other_names', 60)->nullable();
            $table->string('email')->unique();
            $table->string('phone', 20);
            $table->string('password');
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->date('date_of_birth')->nullable();
            $table->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lga_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address')->nullable();
            $table->foreignId('programme_id')->nullable()->constrained()->nullOnDelete()->comment('first choice');
            $table->unsignedSmallInteger('jamb_score')->nullable();
            $table->decimal('putme_score', 5, 2)->nullable();
            $table->decimal('aggregate', 5, 2)->nullable();
            $table->string('photo_path')->nullable();
            $table->enum('status', ['draft', 'submitted', 'under_review', 'admitted', 'not_admitted', 'accepted'])->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('admitted_programme_id')->nullable()->constrained('programmes')->nullOnDelete();
            $table->timestamp('admitted_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['session_id', 'status']);
        });

        Schema::create('applicant_olevels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('sitting')->default(1);
            $table->string('exam_type', 10)->comment('WAEC, NECO, NABTEB, GCE');
            $table->year('exam_year');
            $table->string('exam_number', 20);
            $table->string('subject', 60);
            $table->string('grade', 3);
            $table->unique(['applicant_id', 'sitting', 'subject']);
        });

        Schema::create('applicant_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30)->comment('olevel, jamb_result, birth_certificate, lga_certificate, degree');
            $table->string('path');
            $table->string('original_name');
            $table->timestamps();
            $table->unique(['applicant_id', 'type']);
        });

        Schema::create('screening_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->enum('stage', ['documents', 'department', 'admissions']);
            $table->enum('decision', ['approved', 'rejected', 'query']);
            $table->text('comment')->nullable();
            $table->foreignId('staff_id')->constrained('staff')->restrictOnDelete();
            $table->timestamps();
            $table->index(['applicant_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screening_reviews');
        Schema::dropIfExists('applicant_documents');
        Schema::dropIfExists('applicant_olevels');
        Schema::dropIfExists('applicants');
    }
};
