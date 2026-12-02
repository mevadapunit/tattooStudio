<?php

use App\Http\Controllers\Spa\Inbox\AdvertiseInboxController;
use App\Http\Controllers\Spa\Inbox\ContactInboxController;
use Illuminate\Support\Facades\Route;

// Module: inbox (Admin › Contact, Admin › Advertise): what visitors send through the public website forms.
Route::middleware('spa.auth:ADMIN')->prefix('admin')->name('inbox.')->group(function () {
    Route::prefix('contact')->name('contact.')->controller(ContactInboxController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/counts', 'counts')->name('counts');
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });
    Route::prefix('advertise')->name('advertise.')->controller(AdvertiseInboxController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/counts', 'counts')->name('counts');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/{id}/approve', 'approve')->whereNumber('id')->name('approve');
        Route::post('/{id}/reject', 'reject')->whereNumber('id')->name('reject');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });
});
