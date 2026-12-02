<?php

declare(strict_types=1);

use App\Http\Controllers\Spa\Reviews\PublicReviewController;
use App\Http\Controllers\Spa\Reviews\ReviewController;
use Illuminate\Support\Facades\Route;

// Module: customer reviews. Artist (own) and admin only; sales and the front desk never see them.
Route::middleware('spa.auth:ADMIN,ARTIST')->prefix('reviews')->name('reviews.')->group(function () {
    Route::get('/', [ReviewController::class, 'index'])->name('index');
    Route::get('/summary', [ReviewController::class, 'summary'])->name('summary');
    Route::get('/appointment/{id}', [ReviewController::class, 'forAppointment'])->whereNumber('id')->name('appointment');
    Route::post('/{id}/resend', [ReviewController::class, 'resend'])->whereNumber('id')->middleware('throttle:30,60')->name('resend');
});

// Public review page from the emailed link (no sign-in).
Route::prefix('public/reviews/{token}')->where(['token' => '[A-Za-z0-9_-]{20,100}'])->name('reviews.public.')->group(function () {
    Route::get('/', [PublicReviewController::class, 'show'])->middleware('throttle:60,1')->name('show');
    Route::post('/', [PublicReviewController::class, 'submit'])->middleware('throttle:10,1')->name('submit');
});
