<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
        });

        Schema::create('lgas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('state_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unique(['state_id', 'name']);
        });

        Schema::create('faculties', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('code', 10)->unique();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('code', 10)->unique();
            $table->timestamps();
        });

        Schema::create('programmes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('code', 12)->unique();
            $table->string('award', 30)->comment('e.g. B.Sc., B.A., M.Sc.');
            $table->enum('level_type', ['UG', 'PG'])->default('UG');
            $table->unsignedTinyInteger('duration_years')->default(4);
            $table->unsignedTinyInteger('min_units')->default(15)->comment('per semester');
            $table->unsignedTinyInteger('max_units')->default(24)->comment('per semester');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 9)->unique()->comment('e.g. 2025/2026');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_current')->default(false);
            $table->unsignedTinyInteger('current_semester')->default(1);
            $table->boolean('registration_open')->default(false);
            $table->boolean('admission_open')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_sessions');
        Schema::dropIfExists('programmes');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('faculties');
        Schema::dropIfExists('lgas');
        Schema::dropIfExists('states');
    }
};
