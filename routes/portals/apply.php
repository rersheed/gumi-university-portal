<?php

use App\Http\Controllers\Apply;
use Illuminate\Support\Facades\Route;

Route::prefix('apply')->name('apply.')->group(function () {
    Route::get('schools', [Apply\CatalogueController::class, 'index'])->name('schools');
    Route::get('schools/{school}', [Apply\CatalogueController::class, 'show'])->name('schools.show');

    Route::middleware('guest:applicant')->group(function () {
        Route::get('login', [Apply\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Apply\AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::get('register', [Apply\AuthController::class, 'showRegister'])->name('register');
        Route::post('register', [Apply\AuthController::class, 'register'])->middleware('throttle:10,1');
    });

    Route::middleware('auth:applicant')->group(function () {
        Route::post('logout', [Apply\AuthController::class, 'logout'])->name('logout');

        Route::get('/', [Apply\ApplicationController::class, 'dashboard'])->name('dashboard');
        Route::get('details', [Apply\ApplicationController::class, 'editDetails'])->name('details');
        Route::put('details', [Apply\ApplicationController::class, 'updateDetails']);
        Route::get('olevels', [Apply\ApplicationController::class, 'editOlevels'])->name('olevels');
        Route::put('olevels', [Apply\ApplicationController::class, 'updateOlevels']);
        Route::get('alevels', [Apply\ApplicationController::class, 'editAlevels'])->name('alevels');
        Route::put('alevels', [Apply\ApplicationController::class, 'updateAlevels']);
        Route::get('referees', [Apply\ApplicationController::class, 'editReferees'])->name('referees');
        Route::put('referees', [Apply\ApplicationController::class, 'updateReferees']);
        Route::get('documents', [Apply\ApplicationController::class, 'documents'])->name('documents');
        Route::post('documents', [Apply\ApplicationController::class, 'uploadDocument'])->name('documents.upload');
        Route::post('photo', [Apply\ApplicationController::class, 'uploadPhoto'])->name('photo');
        Route::get('preview', [Apply\ApplicationController::class, 'preview'])->name('preview');
        Route::post('submit', [Apply\ApplicationController::class, 'submit'])->name('submit');

        Route::post('pay/{purpose}', [Apply\ApplicationController::class, 'pay'])->whereIn('purpose', ['application', 'acceptance'])->name('pay');
        Route::get('application-form', [Apply\ApplicationController::class, 'applicationForm'])->name('form');
        Route::get('acknowledgement', [Apply\ApplicationController::class, 'acknowledgement'])->name('acknowledgement');
        Route::get('admission-letter', [Apply\ApplicationController::class, 'letter'])->name('letter');
        Route::post('accept', [Apply\ApplicationController::class, 'accept'])->name('accept');
    });
});
