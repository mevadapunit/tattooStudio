<?php

// Module: auth (sign-in, two-step login, sign-up, verification, password reset, artist requests).
// /login, /logout, /me, /forgot-password and /reset-password stay in routes/spa.php (AuthController).

use App\Http\Controllers\Spa\Auth\ArtistRequestController;
use App\Http\Controllers\Spa\Auth\CaptchaController;
use App\Http\Controllers\Spa\Auth\InviteController;
use App\Http\Controllers\Spa\Auth\PasswordController;
use App\Http\Controllers\Spa\Auth\RegisterController;
use App\Http\Controllers\Spa\Auth\TwoStepLoginController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/login/2fa', [TwoStepLoginController::class, 'verify'])->middleware('throttle:30,1')->name('login.2fa');
    Route::post('/login/2fa/email', [TwoStepLoginController::class, 'email'])->middleware('throttle:20,15')->name('login.2fa.email');

    Route::get('/captcha', [CaptchaController::class, 'show'])->middleware('throttle:30,1')->name('captcha');
    Route::post('/captcha/check', [CaptchaController::class, 'check'])->middleware('throttle:30,1')->name('captcha.check');

    Route::get('/lookups', [RegisterController::class, 'lookups'])->name('lookups');
    Route::get('/username-available', [RegisterController::class, 'usernameAvailable'])->middleware('throttle:40,10')->name('username-available');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:20,15')->name('register');
    Route::post('/otp/send', [RegisterController::class, 'sendOtp'])->middleware('throttle:10,60')->name('otp.send');
    Route::post('/otp/verify-email', [RegisterController::class, 'verifyEmail'])->middleware('throttle:20,15')->name('otp.verify-email');

    Route::post('/password/forgot', [PasswordController::class, 'forgot'])->middleware('throttle:10,60')->name('password.forgot');
    Route::post('/password/reset', [PasswordController::class, 'reset'])->middleware('throttle:20,15')->name('password.reset');

    Route::get('/invites/{token}', [InviteController::class, 'show'])->where('token', '[A-Za-z0-9]{20,200}')->middleware('throttle:30,1')->name('invites.show');
    Route::post('/invites/{token}', [InviteController::class, 'store'])->where('token', '[A-Za-z0-9]{20,200}')->middleware('throttle:20,15')->name('invites.store');

    Route::post('/artist-request', [ArtistRequestController::class, 'store'])->middleware('throttle:5,10')->name('artist-request');
});
