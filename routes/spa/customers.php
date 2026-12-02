<?php

use App\Http\Controllers\Spa\Customers\AdminCustomerController;
use App\Http\Controllers\Spa\Customers\AdminReferralController;
use App\Http\Controllers\Spa\Customers\PublicReferralController;
use App\Http\Controllers\Spa\Customers\ReferralController;
use App\Http\Controllers\Spa\Customers\StudioCustomerController;
use Illuminate\Support\Facades\Route;

// Module: customers (Admin › Customers, Studio › Customers / client profile) and referrals.
// Policies: App\Policies\CustomersPolicy, App\Policies\ReferralPolicy.

Route::prefix('admin/customers')->name('customers.admin.')->middleware('spa.auth:ADMIN')->controller(AdminCustomerController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/counts', 'counts')->name('counts');
    Route::get('/export', 'export')->middleware('throttle:30,1')->name('export');
    Route::get('/availability', 'availability')->middleware('throttle:60,1')->name('availability');
    Route::post('/', 'store')->name('store');
    Route::get('/{id}', 'show')->whereNumber('id')->name('show');
    Route::get('/{id}/payments', 'payments')->whereNumber('id')->name('payments');
    Route::put('/{id}', 'update')->whereNumber('id')->name('update');
    Route::post('/{id}/invite', 'invite')->whereNumber('id')->middleware('throttle:10,1')->name('invite');
    Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
});

Route::prefix('customers')->name('customers.')->controller(StudioCustomerController::class)->group(function () {
    // Customer picker for booking forms: the front desk may use it.
    Route::get('/search', 'search')->middleware(['spa.auth:ADMIN,SALES,ARTIST,desk', 'throttle:60,1'])->name('search');

    Route::middleware('spa.auth:ADMIN,SALES,ARTIST')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::get('/{id}/artworks', 'artworks')->whereNumber('id')->name('artworks');
        Route::put('/{id}/note', 'note')->whereNumber('id')->name('note');
    });
});

Route::prefix('admin/referrals')->name('customers.referrals.admin.')->middleware('spa.auth:ADMIN')->controller(AdminReferralController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/counts', 'counts')->name('counts');
});

Route::prefix('referrals')->name('customers.referrals.')->group(function () {
    Route::post('/check-email', [PublicReferralController::class, 'checkEmail'])->middleware('throttle:20,1')->name('check-email');

    Route::middleware('spa.auth:ARTIST')->controller(ReferralController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/stats', 'stats')->name('stats');
        Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::post('/{id}/resend', 'resend')->whereNumber('id')->middleware('throttle:10,1')->name('resend');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        Route::get('/incoming', 'incoming')->name('incoming');
        Route::post('/incoming/{id}/accept', 'accept')->whereNumber('id')->middleware('throttle:10,1')->name('accept');
        Route::post('/incoming/{id}/reject', 'reject')->whereNumber('id')->middleware('throttle:10,1')->name('reject');
    });
});

// Public email-link landing (no sign-in). Tokens are Laravel-encrypted ids.
Route::prefix('public/referrals')->name('customers.referrals.public.')->controller(PublicReferralController::class)->group(function () {
    Route::get('/{token}', 'show')->where('token', '.+')->middleware('throttle:60,10')->name('show');
    Route::post('/{token}/confirm', 'confirm')->where('token', '.+')->middleware('throttle:10,1')->name('confirm');
    Route::post('/{token}/reject', 'reject')->where('token', '.+')->middleware('throttle:10,1')->name('reject');
});
