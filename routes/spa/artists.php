<?php

use App\Http\Controllers\Spa\Artists\ArtistController;
use App\Http\Controllers\Spa\Artists\ArtistFormController;
use App\Http\Controllers\Spa\Artists\ArtistReportController;
use App\Http\Controllers\Spa\Artists\ArtistRequestController;
use App\Http\Controllers\Spa\Artists\ImpersonationController;
use App\Http\Controllers\Spa\Artists\SalesController;
use Illuminate\Support\Facades\Route;

// Module: artists. Artist management for ADMIN and SALES (sales: only artists they created),
// artist report, artist requests and the sales team (ADMIN only).
Route::middleware('spa.auth:ADMIN,SALES')->prefix('artists')->name('artists.')->group(function () {
    Route::get('/', [ArtistController::class, 'index'])->name('index');
    Route::get('/counts', [ArtistController::class, 'counts'])->name('counts');
    Route::get('/export', [ArtistController::class, 'export'])->middleware('throttle:20,1')->name('export');
    // Artist form (create / edit): ArtistFormController.
    Route::get('/form/options', [ArtistFormController::class, 'options'])->name('form.options');
    Route::get('/availability', [ArtistFormController::class, 'availability'])->middleware('throttle:120,1')->name('availability');
    Route::get('/referral-lookup', [ArtistFormController::class, 'referralLookup'])->middleware('throttle:60,1')->name('referral-lookup');
    Route::post('/extract-date', [ArtistFormController::class, 'extractDate'])->middleware('throttle:20,1')->name('extract-date');
    Route::post('/', [ArtistFormController::class, 'store'])->middleware('throttle:30,1')->name('store');
    Route::get('/{id}', [ArtistController::class, 'show'])->name('show');
    Route::get('/{id}/form', [ArtistFormController::class, 'show'])->name('form.show');
    Route::put('/{id}', [ArtistFormController::class, 'update'])->name('update');
    Route::post('/{id}/files/{kind}', [ArtistFormController::class, 'uploadFile'])->whereIn('kind', ['avatar', 'cover', 'license', 'bbp', 'zelleQr', 'introVideo'])->middleware('throttle:30,1')->name('files.upload');
    Route::delete('/{id}/files/{kind}', [ArtistFormController::class, 'removeFile'])->whereIn('kind', ['avatar', 'cover', 'license', 'bbp', 'zelleQr', 'introVideo'])->name('files.remove');
    Route::put('/{id}/studio-password', [ArtistFormController::class, 'studioPassword'])->middleware('throttle:20,1')->name('studio-password');
    Route::delete('/{id}', [ArtistController::class, 'destroy'])->name('destroy');
    Route::put('/{id}/password', [ArtistController::class, 'updatePassword'])->name('password');
    Route::post('/{id}/hold', [ArtistController::class, 'hold'])->name('hold');
    Route::post('/{id}/impersonate', [ArtistController::class, 'impersonate'])->middleware('throttle:20,1')->name('impersonate');
    Route::post('/{id}/invite', [ArtistController::class, 'invite'])->middleware('throttle:10,1')->name('invite');
    Route::get('/{id}/meta', [ArtistController::class, 'meta'])->name('meta');
    Route::put('/{id}/meta', [ArtistController::class, 'updateMeta'])->name('meta.update');
});

// "Back to my account" after "Sign in as" (admin → artist / sales, sales → their artist).
Route::post('/people/revert', [ImpersonationController::class, 'revert'])->middleware('throttle:30,1')->name('people.revert');
Route::get('/people/revert', [ImpersonationController::class, 'revertAndRedirect'])->middleware('throttle:30,1')->name('people.revert.redirect');

Route::middleware('spa.auth:ADMIN')->group(function () {
    Route::get('/artist-report', [ArtistReportController::class, 'index'])->name('artists.report');
    Route::get('/artist-report/filters', [ArtistReportController::class, 'filters'])->name('artists.report.filters');
    Route::get('/artist-report/export', [ArtistReportController::class, 'export'])->middleware('throttle:20,1')->name('artists.report.export');

    Route::get('/artist-requests', [ArtistRequestController::class, 'index'])->name('artists.requests.index');
    Route::get('/artist-requests/counts', [ArtistRequestController::class, 'counts'])->name('artists.requests.counts');
    Route::get('/artist-requests/{id}', [ArtistRequestController::class, 'show'])->whereNumber('id')->name('artists.requests.show');
    Route::delete('/artist-requests/{id}', [ArtistRequestController::class, 'destroy'])->whereNumber('id')->name('artists.requests.destroy');
    Route::post('/artist-requests/{id}/approve', [ArtistRequestController::class, 'approve'])->whereNumber('id')->middleware('throttle:20,1')->name('artists.requests.approve');
    Route::post('/artist-requests/{id}/reject', [ArtistRequestController::class, 'reject'])->whereNumber('id')->middleware('throttle:20,1')->name('artists.requests.reject');

    Route::prefix('sales')->name('artists.sales.')->group(function () {
        Route::get('/', [SalesController::class, 'index'])->name('index');
        Route::get('/options', [SalesController::class, 'options'])->name('options');
        Route::post('/', [SalesController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::get('/{id}', [SalesController::class, 'show'])->whereNumber('id')->name('show');
        Route::put('/{id}', [SalesController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('/{id}/avatar', [SalesController::class, 'avatar'])->whereNumber('id')->middleware('throttle:20,1')->name('avatar');
        Route::delete('/{id}/avatar', [SalesController::class, 'removeAvatar'])->whereNumber('id')->name('avatar.remove');
        Route::post('/{id}/invite', [SalesController::class, 'invite'])->whereNumber('id')->middleware('throttle:10,1')->name('invite');
        Route::post('/{id}/delete', [SalesController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::post('/{id}/impersonate', [SalesController::class, 'impersonate'])->whereNumber('id')->middleware('throttle:20,1')->name('impersonate');
    });
});
