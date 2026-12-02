<?php

use App\Http\Controllers\Spa\Appointments\AppointmentController;
use App\Http\Controllers\Spa\Appointments\BookingController;
use Illuminate\Support\Facades\Route;

// Module: appointments + calendar. Admin (all artists), sales (their artists), artist and front desk.
Route::middleware('spa.auth:ADMIN,SALES,ARTIST,desk')->name('appointments.')->group(function () {
    Route::prefix('appointments')->group(function () {
        Route::get('/', [AppointmentController::class, 'index'])->name('index');
        Route::get('/design-names', [AppointmentController::class, 'designNames'])->name('design-names');
        Route::get('/form-options', [AppointmentController::class, 'formOptions'])->name('form-options');
        Route::get('/slots', [BookingController::class, 'slots'])->name('slots');
        Route::get('/customers', [BookingController::class, 'customers'])->name('customers');
        Route::get('/by-email', [AppointmentController::class, 'byEmail'])->name('by-email');
        Route::get('/table-export', [AppointmentController::class, 'tableExport'])->middleware('throttle:20,1')->name('table-export');
        Route::get('/export.ics', [AppointmentController::class, 'exportIcs'])->name('export');
        Route::post('/archive', [AppointmentController::class, 'archive'])->name('archive');

        Route::post('/', [BookingController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::get('/{id}', [AppointmentController::class, 'show'])->whereNumber('id')->name('show');
        Route::put('/{id}', [BookingController::class, 'update'])->whereNumber('id')->middleware('throttle:20,1')->name('update');
        Route::delete('/{id}', [AppointmentController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::post('/{id}/copy', [BookingController::class, 'copy'])->whereNumber('id')->middleware('throttle:20,1')->name('copy');
        Route::post('/{id}/reschedule', [BookingController::class, 'reschedule'])->whereNumber('id')->middleware('throttle:20,1')->name('reschedule');
        Route::post('/{id}/cancel', [BookingController::class, 'cancel'])->whereNumber('id')->middleware('throttle:20,1')->name('cancel');
        Route::post('/{id}/deposit', [AppointmentController::class, 'deposit'])->whereNumber('id')->middleware('throttle:20,1')->name('deposit');
        Route::post('/{id}/refund', [AppointmentController::class, 'refund'])->whereNumber('id')->middleware('throttle:20,1')->name('refund');
        Route::post('/{id}/done', [AppointmentController::class, 'done'])->whereNumber('id')->middleware('throttle:20,1')->name('done');
        Route::post('/{id}/consent', [AppointmentController::class, 'consent'])->whereNumber('id')->middleware('throttle:10,1')->name('consent');
    });

    Route::get('/calendar/events', [BookingController::class, 'events'])->name('calendar');
});
