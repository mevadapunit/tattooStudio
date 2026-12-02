<?php

use App\Http\Controllers\Spa\AuthController;
use App\Http\Controllers\Spa\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Vue SPA
|--------------------------------------------------------------------------
| JSON endpoints under /spa-api (web middleware: same session and CSRF cookie as the Blade app),
| Pages are served by the fallback route in RouteServiceProvider (resources/views/spa.blade.php).
| /api stays untouched for the mobile app.
*/

Route::prefix('spa-api')->name('spa-api.')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('me');
    Route::post('/login', [AuthController::class, 'login'])->name('login')->middleware('throttle:30,1');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot-password')->middleware('throttle:5,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('reset-password')->middleware('throttle:10,1');

    Route::get('/dashboard', DashboardController::class)->middleware('spa.auth:desk')->name('dashboard');
    Route::get('/dashboard/calendar', [DashboardController::class, 'calendar'])->middleware('spa.auth:desk')->name('dashboard.calendar');
    Route::get('/dashboard/plans', [DashboardController::class, 'plans'])->middleware('spa.auth:ADMIN,SALES')->name('dashboard.plans');

    // One file per module (routes/spa/<module>.php), each inside this prefix and name group.
    // Authenticated routes use ->middleware('spa.auth[:ROLE,...]'); add `desk` to the few a
    // front-desk (Studio Admin) session may use: 'spa.auth:desk' or 'spa.auth:ARTIST,SALES,desk'.
    foreach (glob(base_path('routes/spa/*.php')) as $file) {
        require $file;
    }

    Route::any('{any}', fn () => \App\Http\Middleware\SpaAuthenticate::error(404, 'NOT_FOUND', 'Not found.'))->where('any', '.*')->name('fallback');
});

