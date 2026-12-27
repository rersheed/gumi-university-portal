<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Everything the old kasuedu1 portal menus offered that the first build did not:
 * part payments and waivers, manual payment commits, registration windows and add/drop,
 * per-student overrides, deferment, discipline, schools attended, content pages,
 * academic calendar, exam timetable, course evaluation, result verification and hostels.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Payments: part payments (PG semester fees), waivers and payments committed by the Bursary.
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('purpose', 30)->change();
            $table->string('status', 20)->default('pending')->change();
            $table->decimal('amount_paid', 12, 2)->default(0)->after('amount');
            $table->decimal('next_amount', 12, 2)->nullable()->after('amount_paid')->comment('amount of the checkout in progress');
            $table->string('note')->nullable()->after('gateway_reference');
        });

        // Invoices paid before this migration: record what was paid so fee checks keep working.
        DB::table('invoices')->where('status', 'paid')->update(['amount_paid' => DB::raw('amount')]);

        Schema::table('fee_items', function (Blueprint $table) {
            $table->string('purpose', 30)->default('school_fees')->change();
        });

        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10)->default('payment')->comment('payment or waiver');
            $table->decimal('amount', 12, 2);
            $table->string('channel', 20)->comment('paystack, remita, bank, pos, transfer, waiver, legacy, fake');
            $table->string('reference', 80)->nullable();
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
        });

        foreach (DB::table('invoices')->where('status', 'paid')->get() as $invoice) {
            DB::table('invoice_payments')->insert([
                'invoice_id' => $invoice->id, 'kind' => 'payment', 'amount' => $invoice->amount,
                'channel' => $invoice->gateway ?: 'legacy', 'reference' => $invoice->gateway_reference,
                'paid_at' => $invoice->paid_at ?? $invoice->updated_at ?? now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Registration windows
        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->date('registration_closes_on')->nullable()->after('registration_open');
            $table->boolean('add_drop_open')->default(false)->after('registration_closes_on');
            $table->date('add_drop_closes_on')->nullable()->after('add_drop_open');
            $table->boolean('exam_card_open')->default(true)->after('add_drop_closes_on');
        });

        // "Enable fees payment", "Open portal for one student", "Enable returning student"
        Schema::create('student_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->string('type', 20)->comment('fees or registration');
            $table->timestamp('expires_at')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'session_id', 'type']);
        });

        Schema::create('course_registration_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->string('action', 10)->comment('added, dropped, reset');
            $table->string('window', 20)->nullable()->comment('registration, add_drop, override, staff');
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['student_id', 'session_id']);
        });

        Schema::create('deferments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->unsignedTinyInteger('sessions')->default(1);
            $table->text('reason');
            $table->string('status', 12)->default('requested')->comment('requested, approved, rejected, ended');
            $table->string('source', 10)->default('student');
            $table->foreignId('decided_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('comment')->nullable();
            $table->timestamps();
            $table->index(['status']);
        });

        Schema::create('disciplinary_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('offence', 150);
            $table->text('details')->nullable();
            $table->string('action', 12)->comment('warning, suspension, rustication, expulsion');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('reference', 60)->nullable()->comment('panel or Senate reference');
            $table->string('status', 10)->default('active')->comment('active or lifted');
            $table->foreignId('recorded_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('student_schools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('qualification', 80)->nullable();
            $table->year('from_year')->nullable();
            $table->year('to_year')->nullable();
            $table->timestamps();
        });

        // Editable text: exam rules, misconduct penalties, user guide, matriculation oath, hostel rules.
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('title', 150);
            $table->longText('body');
            $table->foreignId('updated_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->string('title', 150);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('category', 20)->default('academic')->comment('academic, registration, exams, holiday, other');
            $table->timestamps();
        });

        // CBT / examination timetable
        Schema::create('exam_timetable', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->date('exam_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('venue', 120);
            $table->string('mode', 10)->default('CBT')->comment('CBT or Paper');
            $table->timestamps();
            $table->unique(['session_id', 'course_id']);
        });

        Schema::create('course_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->json('ratings');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->index(['course_id', 'session_id']);
        });

        Schema::create('result_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('result_id')->constrained()->cascadeOnDelete();
            $table->text('reason');
            $table->string('status', 20)->default('awaiting_payment')->comment('awaiting_payment, pending, upheld, corrected');
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('old_total', 5, 2)->nullable();
            $table->decimal('new_total', 5, 2)->nullable();
            $table->text('response')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        // Accommodation
        Schema::create('hostels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('gender', 6)->comment('male, female or mixed');
            $table->string('campus', 60)->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hostel_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hostel_id')->constrained()->cascadeOnDelete();
            $table->string('block', 20)->default('A');
            $table->string('room_no', 20);
            $table->unsignedTinyInteger('capacity')->default(4);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->unique(['hostel_id', 'block', 'room_no']);
        });

        Schema::create('hostel_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_room_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('bed_no');
            $table->string('status', 10)->default('reserved')->comment('reserved or confirmed');
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('allocated_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamps();
            $table->unique(['session_id', 'student_id']);
            $table->unique(['session_id', 'hostel_room_id', 'bed_no']);
        });
    }

    public function down(): void
    {
        foreach (['hostel_allocations', 'hostel_rooms', 'hostels', 'result_verifications', 'course_evaluations', 'exam_timetable',
            'calendar_events', 'pages', 'student_schools', 'disciplinary_actions', 'deferments', 'course_registration_logs',
            'student_overrides', 'invoice_payments'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('academic_sessions', fn (Blueprint $t) => $t->dropColumn(['registration_closes_on', 'add_drop_open', 'add_drop_closes_on', 'exam_card_open']));
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn(['amount_paid', 'next_amount', 'note']));
    }
};
