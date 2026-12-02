<?php

use App\Http\Controllers\Spa\Quotes\ClientController;
use App\Http\Controllers\Spa\Quotes\CommentController;
use App\Http\Controllers\Spa\Quotes\ConsentController;
use App\Http\Controllers\Spa\Quotes\ConsentFormController;
use App\Http\Controllers\Spa\Quotes\QuoteController;
use App\Http\Controllers\Spa\Quotes\WalkInController;
use Illuminate\Support\Facades\Route;

// Module: quotes (quotes, walk-ins, consent / medical form, artwork comments).
Route::name('quotes.')->group(function () {
    // Customer quote requests: artist, sales (their artists), admin.
    Route::middleware('spa.auth:ADMIN,SALES,ARTIST')->prefix('quotes')->group(function () {
        Route::get('/', [QuoteController::class, 'index'])->name('index');
        Route::get('/designs', [QuoteController::class, 'designs'])->name('designs');
        Route::get('/export', [QuoteController::class, 'export'])->middleware('throttle:20,1')->name('export');
        Route::post('/archive', [QuoteController::class, 'archive'])->name('archive');
        Route::get('/{id}', [QuoteController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}/price', [QuoteController::class, 'price'])->whereNumber('id')->middleware('throttle:10,1')->name('price');
        Route::delete('/{id}', [QuoteController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    // Walk-ins: also front desk (Studio Admin).
    Route::middleware('spa.auth:ADMIN,SALES,ARTIST,desk')->prefix('walk-ins')->name('walk-ins.')->group(function () {
        Route::get('/', [WalkInController::class, 'index'])->name('index');
        Route::get('/options', [WalkInController::class, 'options'])->name('options');
        Route::get('/appointments', [WalkInController::class, 'appointments'])->name('appointments');
        Route::post('/', [WalkInController::class, 'store'])->middleware('throttle:10,1')->name('store');
        Route::post('/archive', [WalkInController::class, 'archive'])->name('archive');
        Route::post('/{id}/send', [WalkInController::class, 'send'])->whereNumber('id')->middleware('throttle:10,1')->name('send');
        Route::post('/{id}/convert', [WalkInController::class, 'convert'])->whereNumber('id')->name('convert');
        Route::delete('/{id}', [WalkInController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });
    // Walk-in quote for the payment form (PaymentController::createWalkInQuote).
    Route::post('/walk-ins/quote', [WalkInController::class, 'createQuote'])->middleware('spa.auth:ADMIN,SALES,ARTIST')->name('walk-ins.quote');

    // Consent / medical form, staff side.
    Route::prefix('consent')->name('consent.')->group(function () {
        Route::post('/send', [ConsentController::class, 'send'])->middleware(['spa.auth:ADMIN,SALES,ARTIST,desk', 'throttle:10,1'])->name('send');
        Route::middleware('spa.auth:ADMIN,SALES,ARTIST')->group(function () {
            Route::post('/check', [ConsentController::class, 'check'])->name('check');
            Route::get('/by-payment', [ConsentController::class, 'byPayment'])->name('by-payment');
            Route::get('/conversion', [ConsentController::class, 'conversion'])->name('conversion');
            Route::post('/convert', [ConsentController::class, 'convert'])->name('convert');
        });
    });
    Route::get('/medical-forms/{id}', [ConsentController::class, 'medicalForm'])->whereNumber('id')->middleware('spa.auth:ADMIN,SALES,ARTIST')->name('medical-forms.show');

    // Client profile (artist).
    Route::middleware('spa.auth:ARTIST')->prefix('clients/{id}')->whereNumber('id')->name('clients.')->group(function () {
        Route::get('/', [ClientController::class, 'show'])->name('show');
        Route::get('/artworks', [ClientController::class, 'artworks'])->name('artworks');
        Route::put('/note', [ClientController::class, 'note'])->name('note');
    });

    // Artwork comments.
    Route::middleware('spa.auth:ADMIN,SALES,ARTIST')->prefix('comments')->name('comments.')->group(function () {
        Route::get('/', [CommentController::class, 'index'])->name('index');
        Route::delete('/{id}', [CommentController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    // Public consent form from the emailed, signed link /consent/<token> (no sign-in).
    Route::prefix('consent-form')->name('consent-form.')->group(function () {
        // Old guessable links (/consent/{user}/{artist}/{quote}): always "expired".
        Route::get('/{userId}/{artistId}/{dbid}', [ConsentFormController::class, 'legacy'])
            ->where(['userId' => '[0-9]+', 'artistId' => '[0-9]+', 'dbid' => '[0-9]+'])->middleware('throttle:60,1')->name('legacy');
        Route::get('/{token}', [ConsentFormController::class, 'show'])->where('token', '[A-Za-z0-9_.-]{10,600}')->middleware('throttle:60,1')->name('show');
        Route::post('/{token}', [ConsentFormController::class, 'submit'])->where('token', '[A-Za-z0-9_.-]{10,600}')->middleware('throttle:10,1')->name('submit');
    });
});
