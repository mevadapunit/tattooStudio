<?php

use App\Http\Controllers\Spa\Customer\AppointmentController;
use App\Http\Controllers\Spa\Customer\ArtistController;
use App\Http\Controllers\Spa\Customer\InvoiceController;
use App\Http\Controllers\Spa\Customer\ProfileController;
use App\Http\Controllers\Spa\Customer\QuoteController;
use Illuminate\Support\Facades\Route;

// Module: customer. The customer portal under /account (CUSTOMER only; others' rows are 404).
Route::prefix('customer')->name('customer.')->middleware('spa.auth:CUSTOMER')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:20,1')->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'avatar'])->middleware('throttle:10,1')->name('profile.avatar');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');

    Route::get('/artists', [ArtistController::class, 'index'])->name('artists.index');
    Route::get('/artists/images', [ArtistController::class, 'images'])->name('artists.images');
    Route::get('/artists/lookups', [ArtistController::class, 'lookups'])->name('artists.lookups');
    Route::get('/artists/{id}', [ArtistController::class, 'show'])->whereNumber('id')->name('artists.show');
    Route::get('/artists/{id}/artworks', [ArtistController::class, 'artworks'])->whereNumber('id')->name('artists.artworks');

    Route::get('/quotes', [QuoteController::class, 'index'])->name('quotes.index');
    Route::get('/quotes/counts', [QuoteController::class, 'counts'])->name('quotes.counts');
    Route::get('/quotes/designs', [QuoteController::class, 'designs'])->name('quotes.designs');
    Route::get('/quotes/options', [QuoteController::class, 'options'])->name('quotes.options');
    Route::post('/quotes', [QuoteController::class, 'store'])->middleware('throttle:20,1')->name('quotes.store');
    Route::get('/quotes/{ref}', [QuoteController::class, 'show'])->name('quotes.show');
    Route::get('/quotes/{ref}/booking', [QuoteController::class, 'booking'])->name('quotes.booking');
    Route::get('/quotes/{ref}/slots', [QuoteController::class, 'slots'])->name('quotes.slots');
    Route::post('/quotes/{ref}/book', [QuoteController::class, 'book'])->middleware('throttle:20,1')->name('quotes.book');

    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/appointments/counts', [AppointmentController::class, 'counts'])->name('appointments.counts');
    Route::get('/appointments/designs', [AppointmentController::class, 'designs'])->name('appointments.designs');
    Route::get('/appointments/export.ics', [AppointmentController::class, 'exportIcs'])->middleware('throttle:20,1')->name('appointments.ics');
    Route::get('/appointments/{ref}', [AppointmentController::class, 'show'])->name('appointments.show');
    Route::get('/appointments/{ref}/ics', [AppointmentController::class, 'ics'])->name('appointments.one-ics');
    Route::get('/appointments/{ref}/slots', [AppointmentController::class, 'slots'])->name('appointments.slots');
    Route::post('/appointments/{ref}/reschedule', [AppointmentController::class, 'reschedule'])->middleware('throttle:20,1')->name('appointments.reschedule');
    Route::post('/appointments/{ref}/cancel', [AppointmentController::class, 'cancel'])->middleware('throttle:10,1')->name('appointments.cancel');
    Route::post('/appointments/{ref}/deposit', [AppointmentController::class, 'deposit'])->middleware('throttle:10,1')->name('appointments.deposit');
    Route::post('/appointments/{ref}/deposit/receipt', [AppointmentController::class, 'receipt'])->middleware('throttle:10,1')->name('appointments.receipt');
    Route::get('/appointments/{ref}/deposit/receipt', [AppointmentController::class, 'showReceipt'])->name('appointments.receipt.show');
    Route::post('/appointments/{ref}/confirm', [AppointmentController::class, 'confirm'])->middleware('throttle:20,1')->name('appointments.confirm');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/summary', [InvoiceController::class, 'summary'])->name('invoices.summary');
    Route::get('/invoices/{id}/pdf', [InvoiceController::class, 'pdf'])->whereNumber('id')->name('invoices.pdf');
});
