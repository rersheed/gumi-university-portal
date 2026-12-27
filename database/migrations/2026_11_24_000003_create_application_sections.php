<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional parts of the application form that the admin switches on per level (entry mode):
 * referees, A-level results and a thesis / research proposal upload. Also the applicant's next of kin.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Next of kin, asked of every applicant and copied to the student profile on acceptance.
        Schema::table('applicants', function (Blueprint $table) {
            $table->string('nok_name', 120)->nullable()->after('address');
            $table->string('nok_relationship', 40)->nullable()->after('nok_name');
            $table->string('nok_phone', 20)->nullable()->after('nok_relationship');
            $table->string('nok_address')->nullable()->after('nok_phone');
            // Guardian, when the level's form asks for one.
            $table->string('guardian_name', 120)->nullable()->after('nok_address');
            $table->string('guardian_relationship', 40)->nullable()->after('guardian_name');
            $table->string('guardian_occupation', 120)->nullable()->after('guardian_relationship');
            $table->string('guardian_phone', 20)->nullable()->after('guardian_occupation');
            $table->string('guardian_email')->nullable()->after('guardian_phone');
            $table->string('guardian_address')->nullable()->after('guardian_email');
        });

        // Portal-wide switches set by the admin, e.g. whether names and photos lock once entered.
        Schema::create('portal_settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('application_sections', function (Blueprint $table) {
            $table->id();
            $table->string('entry_mode', 20);
            $table->string('section', 20)->comment('referees, alevels, proposal, guardian');
            $table->string('mode', 10)->default('off')->comment('off, optional, required');
            $table->unsignedTinyInteger('count')->nullable()->comment('number of referees');
            $table->timestamps();
            $table->unique(['entry_mode', 'section']);
        });

        Schema::create('applicant_referees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('name', 120);
            $table->string('occupation', 120);
            $table->string('organisation', 150)->nullable();
            $table->string('email');
            $table->string('phone', 20);
            $table->string('relationship', 60)->nullable();
            $table->timestamps();
            $table->unique(['applicant_id', 'position']);
        });

        Schema::create('applicant_alevels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('sitting')->default(1);
            $table->string('exam_type', 30);
            $table->year('exam_year');
            $table->string('exam_number', 20);
            $table->string('subject', 60);
            $table->string('grade', 2);
            $table->timestamps();
            $table->unique(['applicant_id', 'sitting', 'subject']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_alevels');
        Schema::dropIfExists('applicant_referees');
        Schema::dropIfExists('application_sections');
        Schema::dropIfExists('portal_settings');
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropColumn(['nok_name', 'nok_relationship', 'nok_phone', 'nok_address', 'guardian_name', 'guardian_relationship',
                'guardian_occupation', 'guardian_phone', 'guardian_email', 'guardian_address']);
        });
    }
};
