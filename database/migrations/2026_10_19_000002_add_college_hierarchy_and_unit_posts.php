<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_schools', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->constrained('admission_schools')->nullOnDelete();
            $table->string('kind', 20)->default('school');
            $table->boolean('accepts_applications')->default(true);
        });

        Schema::create('unit_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->string('duty', 20);
            $table->unique(['admission_school_id', 'staff_id', 'duty']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_assignments');
        Schema::table('admission_schools', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn(['kind', 'accepts_applications']);
        });
    }
};
