<?php

use App\Http\Controllers\Exams;
use Illuminate\Support\Facades\Route;

// The Exams portal uses staff logins; /exams/login simply forwards to the staff sign-in page.
Route::redirect('exams/login', '/staff/login?to=exams')->name('exams.login');

Route::prefix('exams')->name('exams.')->middleware('auth:staff')->group(function () {
    Route::get('/', [Exams\DashboardController::class, 'index'])->name('dashboard');

    Route::get('sheets/{course}', [Exams\ScoreSheetController::class, 'show'])->name('sheets.show');
    Route::post('sheets/{course}/scores', [Exams\ScoreSheetController::class, 'save'])->name('sheets.save');
    Route::post('sheets/{course}/upload', [Exams\ScoreSheetController::class, 'upload'])->name('sheets.upload');
    Route::get('sheets/{course}/template', [Exams\ScoreSheetController::class, 'template'])->name('sheets.template');
    Route::post('sheets/{course}/submit', [Exams\ScoreSheetController::class, 'submit'])->name('sheets.submit');

    Route::middleware('role:hod,dean,exams_officer')->group(function () {
        Route::get('approvals', [Exams\ApprovalController::class, 'index'])->name('approvals');
        Route::get('approvals/{sheet}', [Exams\ApprovalController::class, 'show'])->name('approvals.show');
        Route::post('approvals/{sheet}/approve', [Exams\ApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('approvals/{sheet}/return', [Exams\ApprovalController::class, 'returnSheet'])->name('approvals.return');
        Route::post('approvals/{sheet}/publish', [Exams\ApprovalController::class, 'publish'])->name('approvals.publish');

        Route::get('broadsheet', [Exams\ReportController::class, 'broadsheet'])->name('broadsheet');
        Route::get('transcripts', [Exams\ReportController::class, 'transcripts'])->name('transcripts');
        Route::get('transcripts/{student}', [Exams\ReportController::class, 'transcript'])->name('transcripts.show');
    });

    Route::middleware('role:exams_officer')->group(function () {
        Route::get('timetable', [Exams\TimetableController::class, 'index'])->name('timetable');
        Route::post('timetable', [Exams\TimetableController::class, 'store']);
        Route::put('timetable/{entry}', [Exams\TimetableController::class, 'update'])->name('timetable.update');
        Route::delete('timetable/{entry}', [Exams\TimetableController::class, 'destroy'])->name('timetable.destroy');

        Route::get('verifications', [Exams\VerificationController::class, 'index'])->name('verifications');
        Route::post('verifications/{verification}/decide', [Exams\VerificationController::class, 'decide'])->name('verifications.decide');
    });

    Route::get('evaluations', [Exams\EvaluationController::class, 'index'])->middleware('role:hod,dean,exams_officer')->name('evaluations');

    Route::get('grading', [Exams\ReportController::class, 'grading'])->name('grading');
});
