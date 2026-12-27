<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 10)->unique();
            $table->enum('purpose', ['application', 'acceptance', 'school_fees'])->default('school_fees');
            $table->timestamps();
        });

        // Who pays what. Null in a filter column means "applies to everyone"; the most specific rows win in FeeResolver.
        Schema::create('fee_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->enum('level_type', ['UG', 'PG'])->nullable();
            $table->foreignId('faculty_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('level')->nullable();
            $table->enum('residency', ['indigene', 'non_indigene', 'foreign'])->nullable();
            $table->enum('student_type', ['new', 'returning'])->nullable();
            $table->decimal('amount', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->morphs('payable'); // Applicant or Student
            $table->foreignId('session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->enum('purpose', ['application', 'acceptance', 'school_fees']);
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['pending', 'paid', 'cancelled'])->default('pending');
            $table->string('gateway', 20)->nullable();
            $table->string('gateway_reference', 60)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['session_id', 'purpose', 'status']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 120);
            $table->decimal('amount', 12, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('fee_schedules');
        Schema::dropIfExists('fee_items');
    }
};
