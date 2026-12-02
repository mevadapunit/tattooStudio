<?php

use App\Http\Controllers\Spa\ArtistAccount\AccountHoldController;
use App\Http\Controllers\Spa\ArtistAccount\AgreementController;
use App\Http\Controllers\Spa\ArtistAccount\ArtistSessionOnly;
use App\Http\Controllers\Spa\ArtistAccount\ProfileController;
use App\Http\Controllers\Spa\Artists\ArtistFormController;
use Illuminate\Support\Facades\Route;

// Module: artistaccount (the signed-in artist's own profile, license agreement, account hold).
Route::prefix('artist-account')->name('artistaccount.')->group(function () {
    // Artist Profile (artists.profile / artists.profileUpdate). Artist only, no front desk.
    Route::middleware('spa.auth:ARTIST')->group(function () {
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/profile/options', [ArtistFormController::class, 'options'])->name('profile.options');
        Route::post('/profile/extract-date', [ArtistFormController::class, 'extractDate'])->name('profile.extract-date')->middleware('throttle:20,1');
        Route::post('/profile/files/{kind}', [ArtistFormController::class, 'uploadFile'])->whereIn('kind', ['avatar', 'cover', 'license', 'bbp', 'zelleQr', 'introVideo'])->middleware('throttle:30,1')->name('profile.files.upload');
        Route::delete('/profile/files/{kind}', [ArtistFormController::class, 'removeFile'])->whereIn('kind', ['avatar', 'cover', 'license', 'bbp', 'zelleQr', 'introVideo'])->name('profile.files.remove');
        Route::put('/profile/studio-password', [ArtistFormController::class, 'studioPassword'])->middleware('throttle:20,1')->name('profile.studio-password');
    });

    // License agreement: must work before the artist is verified, so NOT spa.auth (whose artist
    // chain sends unverified artists back to the agreement). See ArtistSessionOnly.
    Route::middleware(ArtistSessionOnly::class)->group(function () {
        Route::get('/agreement', [AgreementController::class, 'show'])->name('agreement.show');
        Route::post('/agreement', [AgreementController::class, 'store'])->name('agreement.store')->middleware('throttle:5,1');
    });

    // Public /account-blocked page: is the signed-in artist on hold?
    Route::get('/hold', AccountHoldController::class)->name('hold');
});
