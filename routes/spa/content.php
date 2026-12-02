<?php

use App\Http\Controllers\Spa\Content\ConventionController;
use App\Http\Controllers\Spa\Content\TravelController;
use App\Http\Controllers\Spa\Content\TutorialAdminController;
use App\Http\Controllers\Spa\Content\TutorialLearnController;
use Illuminate\Support\Facades\Route;

// Module: content (tutorials, conventions review, artist travel).
Route::prefix('content')->name('content.')->group(function () {
    // Admin › Tutorials ({id} also accepts the encrypted ids of the Blade URLs).
    Route::middleware('spa.auth:ADMIN')->prefix('admin/tutorials')->name('admin-tutorials.')->group(function () {
        Route::get('/', [TutorialAdminController::class, 'index'])->name('index');
        Route::post('/', [TutorialAdminController::class, 'store'])->name('store');
        Route::post('/reorder', [TutorialAdminController::class, 'reorder'])->name('reorder');
        Route::get('/{id}', [TutorialAdminController::class, 'show'])->name('show');
        Route::post('/{id}', [TutorialAdminController::class, 'update'])->name('update');
        Route::delete('/{id}', [TutorialAdminController::class, 'destroy'])->name('destroy');
    });

    // Artist & sales learning path.
    Route::middleware('spa.auth:ARTIST,SALES')->prefix('tutorials')->name('tutorials.')->group(function () {
        Route::get('/', [TutorialLearnController::class, 'index'])->name('index');
        Route::get('/{id}', [TutorialLearnController::class, 'show'])->name('show');
        Route::post('/{id}/complete', [TutorialLearnController::class, 'complete'])->name('complete');
    });

    // Admin › Conventions (public submissions).
    Route::middleware('spa.auth:ADMIN')->prefix('conventions')->name('conventions.')->group(function () {
        Route::get('/', [ConventionController::class, 'index'])->name('index');
        Route::get('/{id}', [ConventionController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}', [ConventionController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('/{id}/approve', [ConventionController::class, 'approve'])->whereNumber('id')->middleware('throttle:30,1')->name('approve');
        Route::post('/{id}/reject', [ConventionController::class, 'reject'])->whereNumber('id')->middleware('throttle:30,1')->name('reject');
    });

    // Traveling (plan-gated for Tier L artists inside the controller).
    Route::middleware('spa.auth:ARTIST,SALES')->prefix('travel')->name('travel.')->group(function () {
        Route::get('/', [TravelController::class, 'index'])->name('index');
        Route::get('/artists', [TravelController::class, 'artists'])->name('artists');
        Route::post('/', [TravelController::class, 'store'])->middleware('throttle:10,1')->name('store');
        Route::get('/{id}', [TravelController::class, 'show'])->name('show');
        Route::put('/{id}', [TravelController::class, 'update'])->middleware('throttle:10,1')->name('update');
        Route::delete('/{id}', [TravelController::class, 'destroy'])->name('destroy');
    });
});
