<?php

use App\Http\Controllers\Student;
use Illuminate\Support\Facades\Route;

Route::prefix('student')->name('student.')->group(function () {
    Route::middleware('guest:student')->group(function () {
        Route::get('login', [Student\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Student\AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::get('forgot-password', [\App\Http\Controllers\PortalPasswordResetController::class, 'request'])->defaults('portal', 'student')->name('password.request');
        Route::post('forgot-password', [\App\Http\Controllers\PortalPasswordResetController::class, 'send'])->defaults('portal', 'student')->middleware('throttle:5,1');
        Route::get('reset-password/{token}', [\App\Http\Controllers\PortalPasswordResetController::class, 'edit'])->defaults('portal', 'student')->name('password.reset');
        Route::post('reset-password', [\App\Http\Controllers\PortalPasswordResetController::class, 'update'])->defaults('portal', 'student')->middleware('throttle:10,1')->name('password.update');
    });

    Route::middleware('auth:student')->group(function () {
        Route::post('logout', [Student\AuthController::class, 'logout'])->name('logout');

        Route::get('/', [Student\DashboardController::class, 'index'])->name('dashboard');

        Route::get('profile', [Student\ProfileController::class, 'edit'])->name('profile');
        Route::put('profile', [Student\ProfileController::class, 'update']);
        Route::post('profile/photo', [Student\ProfileController::class, 'photo'])->name('profile.photo');
        Route::put('password', [Student\ProfileController::class, 'password'])->name('password');

        Route::get('fees', [Student\FeeController::class, 'index'])->name('fees');
        Route::post('fees/pay', [Student\FeeController::class, 'pay'])->name('fees.pay');

        Route::get('courses', [Student\CourseRegistrationController::class, 'index'])->name('courses');
        Route::post('courses', [Student\CourseRegistrationController::class, 'store']);
        Route::get('courses/form', [Student\CourseRegistrationController::class, 'form'])->name('courses.form');
        Route::get('exam-card', [Student\CourseRegistrationController::class, 'examCard'])->name('exam-card');

        Route::get('results', [Student\ResultController::class, 'index'])->name('results');
        Route::get('results/statement', [Student\ResultController::class, 'statement'])->name('results.statement');

        // Profile extras from the old portal
        Route::post('profile/signature', [Student\ProfileController::class, 'signature'])->name('profile.signature');
        Route::post('profile/schools', [Student\ProfileController::class, 'addSchool'])->name('schools.store');
        Route::delete('profile/schools/{school}', [Student\ProfileController::class, 'removeSchool'])->name('schools.destroy');
        Route::get('forms/{form}', [Student\FormsController::class, 'show'])->whereIn('form', array_keys(Student\FormsController::FORMS))->name('forms');

        // Course registration history and add/drop
        Route::get('courses/history', [Student\CourseRegistrationController::class, 'history'])->name('courses.history');

        // Examinations
        Route::get('exams/timetable', [Student\ExamController::class, 'timetable'])->name('timetable');
        Route::get('exams/evaluation', [Student\ExamController::class, 'evaluations'])->name('evaluations');
        Route::post('exams/evaluation/{registration}', [Student\ExamController::class, 'evaluate'])->name('evaluations.store');
        Route::get('exams/verification', [Student\ExamController::class, 'verifications'])->name('verifications');
        Route::post('exams/verification', [Student\ExamController::class, 'requestVerification'])->name('verifications.store');

        // Information pages and calendar
        Route::get('info/calendar', [Student\InfoController::class, 'calendar'])->name('calendar');
        Route::get('info/{slug}', [Student\InfoController::class, 'page'])->whereIn('slug', Student\InfoController::PAGES)->name('info');

        // Accommodation
        Route::get('hostel', [Student\HostelController::class, 'index'])->name('hostel');
        Route::post('hostel/reserve', [Student\HostelController::class, 'reserve'])->name('hostel.reserve');
        Route::post('hostel/cancel', [Student\HostelController::class, 'cancel'])->name('hostel.cancel');

        // Deferment requests
        Route::get('deferment', [Student\DefermentController::class, 'index'])->name('deferment');
        Route::post('deferment', [Student\DefermentController::class, 'store']);
    });
});
