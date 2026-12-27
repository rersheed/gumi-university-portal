<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->foreignId('admission_school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_open')->default(false);
            $table->unique(['session_id', 'admission_school_id', 'programme_id'], 'admission_offerings_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_offerings');
    }
};
