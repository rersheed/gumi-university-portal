<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Public admissions pages: what each programme shows guests, a contact email per department,
 * FAQs and the enquiry inbox. Contact details and office hours live in portal_settings (PortalSetting).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programmes', function (Blueprint $table) {
            $table->string('slug', 120)->nullable()->after('code');
            $table->text('summary')->nullable();
            $table->unsignedSmallInteger('utme_cutoff')->nullable();
            $table->json('entry_modes')->nullable();
            $table->text('utme_subjects')->nullable();
            $table->text('olevel_requirements')->nullable();
            $table->text('de_requirements')->nullable();
            $table->json('study_topics')->nullable();
            $table->boolean('show_publicly')->default(true);
        });

        // Backfill slugs from award + name (e.g. "mba-business-administration"), unique per programme.
        $used = [];
        foreach (DB::table('programmes')->orderBy('id')->get(['id', 'award', 'name']) as $p) {
            $base = Str::slug($p->award.' '.$p->name) ?: 'programme';
            $slug = $base;
            for ($n = 2; in_array($slug, $used, true); $n++) {
                $slug = "{$base}-{$n}";
            }
            $used[] = $slug;
            DB::table('programmes')->where('id', $p->id)->update(['slug' => $slug]);
        }
        Schema::table('programmes', function (Blueprint $table) {
            $table->unique('slug');
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->string('public_email')->nullable();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email');
            $table->string('jamb_reg_no', 20)->nullable();
            $table->string('topic', 20)->comment('programmes, payments, portal, screening');
            $table->text('message');
            $table->string('status', 10)->default('new')->comment('new, answered, closed');
            $table->foreignId('handled_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
        Schema::dropIfExists('faqs');
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('public_email');
        });
        Schema::table('programmes', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'summary', 'utme_cutoff', 'entry_modes', 'utme_subjects', 'olevel_requirements', 'de_requirements', 'study_topics', 'show_publicly']);
        });
    }
};
