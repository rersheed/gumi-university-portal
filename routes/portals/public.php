<?php

use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

/*
| Public admissions pages: no sign-in. Programmes, a programme's details, fees and how to apply, and contact.
*/
Route::get('programmes', [PublicSiteController::class, 'programmes'])->name('public.programmes');
Route::get('programmes/{slug}', [PublicSiteController::class, 'programme'])->where('slug', '[a-z0-9\-]+')->name('public.programmes.show');
Route::get('fees-and-how-to-apply', [PublicSiteController::class, 'fees'])->name('public.fees');
Route::get('contact', [PublicSiteController::class, 'contact'])->name('public.contact');
Route::post('contact', [PublicSiteController::class, 'storeEnquiry'])->middleware('throttle:5,1')->name('public.contact.store');
