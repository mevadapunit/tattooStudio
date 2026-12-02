<?php

use App\Http\Controllers\Spa\Billing\AdminSubscriptionController;
use App\Http\Controllers\Spa\Billing\ArtistBillingController;
use App\Http\Controllers\Spa\Billing\ArtistBillingGate;
use App\Http\Controllers\Spa\Billing\BillingLogController;
use App\Http\Controllers\Spa\Billing\PlanController;
use App\Http\Controllers\Spa\Billing\RetryPaymentController;
use App\Http\Controllers\Spa\Billing\SalesSubscriptionController;
use Illuminate\Support\Facades\Route;

// Module: billing (subscriptions, plans, ACH, billing logs).
Route::prefix('billing')->name('billing.')->group(function () {
    // Artist: own plan and bank. No subscription/agreement check here (ArtistBillingGate), because
    // this is where CheckArtistSubscription sends artists, exactly like the Blade routes.
    Route::middleware(ArtistBillingGate::class)->controller(ArtistBillingController::class)->group(function () {
        Route::get('/me', 'overview')->name('me');
        Route::get('/preview/{planId}', 'preview')->whereNumber('planId')->name('preview');
        Route::post('/subscribe', 'subscribe')->middleware('throttle:6,1')->name('subscribe');
        Route::post('/limited', 'limitedAccess')->middleware('throttle:6,1')->name('limited');
        Route::post('/bank', 'linkBank')->middleware('throttle:6,1')->name('bank.store');
        Route::get('/bank/history', 'bankHistory')->name('bank.history');
        Route::put('/bank/{id}', 'updateBank')->whereNumber('id')->middleware('throttle:6,1')->name('bank.update');
        Route::post('/bank/{id}/primary', 'setPrimary')->whereNumber('id')->name('bank.primary');
        Route::post('/bank/{id}/stop', 'stopPayments')->whereNumber('id')->middleware('throttle:6,1')->name('bank.stop');
        Route::post('/fc/session', 'fcSession')->middleware('throttle:10,1')->name('fc.session');
        Route::post('/fc/status', 'fcStatus')->middleware('throttle:60,1')->name('fc.status');
        Route::post('/failures/{id}/retry', 'retry')->whereNumber('id')->middleware('throttle:5,1')->name('failures.retry');
    });

    // Retry a failed payment from the email link (the token is checked before the sign-in).
    Route::get('/retry/{token}', [RetryPaymentController::class, 'show'])->middleware('throttle:30,1')->name('retry.show');
    Route::post('/retry/{token}', [RetryPaymentController::class, 'process'])->middleware('throttle:5,1')->name('retry.process');

    // Sales: their artists' plans.
    Route::middleware('spa.auth:SALES')->prefix('sales')->name('sales.')->controller(SalesSubscriptionController::class)->group(function () {
        Route::get('/artists', 'index')->name('artists');
        Route::get('/artists/counts', 'counts')->name('artists.counts');
    });

    // Admin.
    Route::middleware('spa.auth:ADMIN')->prefix('admin')->name('admin.')->group(function () {
        Route::controller(AdminSubscriptionController::class)->group(function () {
            Route::get('/artists', 'artists')->name('artists');
            Route::get('/artists/counts', 'counts')->name('artists.counts');
            Route::get('/artists/{id}', 'show')->whereNumber('id')->name('artists.show');
            Route::post('/artists/{id}/assign', 'assign')->whereNumber('id')->middleware('throttle:30,1')->name('artists.assign');
            Route::post('/artists/{id}/free-plan', 'freePlan')->whereNumber('id')->middleware('throttle:30,1')->name('artists.free-plan');
            Route::get('/logs', 'logs')->name('logs');
            Route::get('/report', 'report')->name('report');
            Route::get('/report/export', 'export')->middleware('throttle:30,1')->name('report.export');
        });

        Route::controller(PlanController::class)->group(function () {
            Route::get('/plans', 'index')->name('plans');
            Route::post('/plans', 'store')->name('plans.store');
            Route::put('/plans/{id}', 'update')->whereNumber('id')->name('plans.update');
            Route::delete('/plans/{id}', 'destroy')->whereNumber('id')->name('plans.destroy');
            Route::post('/features', 'storeFeature')->name('features.store');
            Route::post('/features/toggle', 'toggle')->name('features.toggle');
            Route::post('/features/reorder', 'reorder')->name('features.reorder');
            Route::put('/features/{id}', 'updateFeature')->whereNumber('id')->name('features.update');
            Route::delete('/features/{id}', 'destroyFeature')->whereNumber('id')->name('features.destroy');
        });

        Route::controller(BillingLogController::class)->prefix('logs')->name('logs.')->group(function () {
            Route::get('/options', 'options')->name('options');
            Route::get('/success', 'success')->name('success');
            Route::get('/success/export', 'exportSuccess')->middleware('throttle:30,1')->name('success.export');
            Route::get('/failure', 'failure')->name('failure');
            Route::post('/failure/{id}/email', 'sendEmail')->whereNumber('id')->middleware('throttle:10,1')->name('failure.email');
            Route::post('/failure/{id}/payment-link', 'sendPaymentLink')->whereNumber('id')->middleware('throttle:10,1')->name('failure.link');
        });
    });
});
