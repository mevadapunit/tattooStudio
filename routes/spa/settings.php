<?php

// Module: settings (Settings page in every panel: password, two-step login, devices; admin SMTP).

use App\Http\Controllers\Spa\Settings\MailSettingsController;
use App\Http\Controllers\Spa\Settings\SecurityController;
use App\Http\Controllers\Spa\Settings\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('settings.')->middleware('spa.auth')->group(function () {
    Route::post('/password/change', [SecurityController::class, 'changePassword'])->middleware('throttle:20,15')->name('password.change');
    Route::get('/sessions', [SecurityController::class, 'sessions'])->name('sessions');
    Route::post('/sessions/revoke', [SecurityController::class, 'revoke'])->name('sessions.revoke');
    Route::delete('/sessions/{id}', [SecurityController::class, 'destroy'])->name('sessions.destroy');

    Route::get('/2fa/status', [TwoFactorController::class, 'status'])->name('2fa.status');
    Route::post('/2fa/setup', [TwoFactorController::class, 'setup'])->name('2fa.setup');
    Route::post('/2fa/enable', [TwoFactorController::class, 'enable'])->name('2fa.enable');
    Route::post('/2fa/email/send', [TwoFactorController::class, 'sendEmail'])->name('2fa.email.send');
    Route::post('/2fa/email/enable', [TwoFactorController::class, 'enableEmail'])->name('2fa.email.enable');
    Route::post('/2fa/disable', [TwoFactorController::class, 'disable'])->name('2fa.disable');
    Route::post('/2fa/backup-codes', [TwoFactorController::class, 'backupCodes'])->name('2fa.backup-codes');
});

Route::prefix('admin')->name('settings.')->middleware('spa.auth:ADMIN')->group(function () {
    Route::get('/mail-settings', [MailSettingsController::class, 'show'])->name('mail.show');
    Route::put('/mail-settings', [MailSettingsController::class, 'update'])->name('mail.update');
    Route::post('/mail-settings/test', [MailSettingsController::class, 'test'])->middleware('throttle:10,10')->name('mail.test');
});
