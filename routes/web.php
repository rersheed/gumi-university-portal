<?php

use App\Http\Controllers\FileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\VerifyController;
use Illuminate\Support\Facades\Route;

/*
| One Laravel app, four portals. Each portal lives under its own path prefix:
|   /apply    Admissions & screening (applicants)
|   /student  Registration & results (students)
|   /staff    Staff self-service and administration
|   /exams    Score entry, approvals, GPA, broadsheets, transcripts
| On cPanel you can also point subdomains (apply.gumiuniversity.example, ...) at the same public folder.
*/

if ($applyDomain = config('university.apply_domain')) {
    Route::domain($applyDomain)->group(function () {
        // The admissions site opens on the public Programmes page; the forms catalogue is at /apply/schools.
        Route::get('/', [App\Http\Controllers\PublicSiteController::class, 'programmes'])->name('apply.home');
        Route::get('schools/{school}', [App\Http\Controllers\Apply\CatalogueController::class, 'show'])->name('apply.schools.public');
    });
}

// The university website, then the four portals behind it.
Route::get('/', App\Http\Controllers\UniversitySiteController::class)->name('home');
Route::get('/portals', HomeController::class)->name('portals');

// Anyone can scan a document's QR code to check it is genuine.
Route::get('/verify/{code}', [VerifyController::class, 'show'])->where('code', '[A-Za-z0-9_\-\.]+')->middleware('throttle:60,1')->name('verify');
Route::get('/verify/{code}/photo', [VerifyController::class, 'photo'])->where('code', '[A-Za-z0-9_\-\.]+')->middleware('throttle:60,1')->name('verify.photo');

Route::get('/lookups/lgas/{state}', [LookupController::class, 'lgas'])->name('lookups.lgas');

// Payments are shared by applicants and students.
Route::get('/pay/{invoice:reference}', [PaymentController::class, 'checkout'])->name('payments.checkout');
Route::get('/pay/{invoice:reference}/callback', [PaymentController::class, 'callback'])->name('payments.callback');
Route::get('/pay/{invoice:reference}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
Route::get('/payments/test-gateway/{invoice}', [PaymentController::class, 'fakePage'])->name('payments.fake');
Route::post('/payments/test-gateway/{invoice}', [PaymentController::class, 'fakeApprove'])->name('payments.fake.approve');

// Uploaded photos and documents are private; this checks who is asking before serving them.
Route::get('/files/{kind}/{id}', [FileController::class, 'show'])->where('kind', 'applicant-photo|applicant-document|student-photo|student-signature|staff-photo')->name('files.show');

require __DIR__.'/portals/public.php';
require __DIR__.'/portals/apply.php';
require __DIR__.'/portals/student.php';
require __DIR__.'/portals/staff.php';
require __DIR__.'/portals/exams.php';
