<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->string('staff_no', 20)->unique();
            $table->string('title', 20)->nullable();
            $table->string('surname', 60);
            $table->string('first_name', 60);
            $table->string('other_names', 60)->nullable();
            $table->string('email')->unique();
            $table->string('phone', 20)->nullable();
            $table->string('password');
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->date('date_of_birth')->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('faculty_id')->nullable()->constrained()->nullOnDelete()->comment('for deans and faculty officers');
            $table->enum('cadre', ['academic', 'non_academic'])->default('academic');
            $table->string('rank', 80)->nullable();
            $table->json('roles')->nullable();
            $table->date('first_appointed_on')->nullable();
            $table->enum('status', ['active', 'on_leave', 'retired', 'inactive'])->default('active');
            $table->string('photo_path')->nullable();
            $table->rememberToken();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('staff_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->string('qualification', 60);
            $table->string('course', 150)->nullable();
            $table->string('institution', 150);
            $table->year('year_obtained')->nullable();
            $table->string('grade', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('staff_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->enum('type', ['journal', 'conference', 'book', 'chapter'])->default('journal');
            $table->string('title');
            $table->string('authors')->nullable();
            $table->string('venue')->nullable()->comment('journal, conference or publisher');
            $table->year('year')->nullable();
            $table->string('url')->nullable();
            $table->timestamps();
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->enum('type', ['annual', 'casual', 'sick', 'study', 'maternity'])->default('annual');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->text('reason')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('staff_publications');
        Schema::dropIfExists('staff_qualifications');
        Schema::dropIfExists('staff');
    }
};
