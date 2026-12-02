<?php

declare(strict_types=1);

use App\Http\Controllers\Spa\Notifications\NotificationController;
use Illuminate\Support\Facades\Route;

// Module: notifications (all roles, front desk included).
Route::middleware('spa.auth:desk')->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('/summary', [NotificationController::class, 'summary'])->name('summary');
    Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
    Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
    Route::post('/{id}/read', [NotificationController::class, 'read'])->whereNumber('id')->name('read');
    Route::post('/delete', [NotificationController::class, 'destroy'])->name('delete');
    Route::delete('/{id}', [NotificationController::class, 'destroyOne'])->whereNumber('id')->name('destroy');
});
