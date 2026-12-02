<?php

use App\Http\Controllers\Spa\PublicSite\ArtistDirectoryController;
use App\Http\Controllers\Spa\PublicSite\EventsController;
use App\Http\Controllers\Spa\PublicSite\FormsController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

// Module: public (website pages for visitors; no sign-in). Reads are throttled loosely, forms at 10/min.
// Named limiters, so these counters are per IP and per purpose (a bare `throttle:10,1` shares one counter per IP
// with every other route that uses it).
RateLimiter::for('public-reads', fn (Request $r) => Limit::perMinute(120)->by('public-reads|'.$r->ip()));
RateLimiter::for('public-captcha', fn (Request $r) => Limit::perMinute(30)->by('public-captcha|'.$r->ip()));
RateLimiter::for('public-forms', fn (Request $r) => Limit::perMinute(10)->by('public-forms|'.$r->ip()));
RateLimiter::for('public-analyzer', fn (Request $r) => Limit::perHour(20)->by('public-analyzer|'.$r->ip()));

Route::prefix('public')->name('public.')->group(function () {
    Route::middleware('throttle:public-reads')->group(function () {
        Route::get('/lookups', [ArtistDirectoryController::class, 'lookups'])->name('lookups');
        Route::get('/artists', [ArtistDirectoryController::class, 'index'])->name('artists.index');
        Route::get('/artists/images', [ArtistDirectoryController::class, 'index'])->name('artists.images');
        Route::get('/artists/{username}', [ArtistDirectoryController::class, 'show'])->name('artists.show');
        Route::get('/artists/{username}/artworks', [ArtistDirectoryController::class, 'artworks'])->name('artists.artworks');
        Route::get('/locator', [ArtistDirectoryController::class, 'locator'])->name('locator');
        Route::get('/conventions', [EventsController::class, 'conventions'])->name('conventions.index');
        Route::get('/conventions/filters', [EventsController::class, 'conventionFilters'])->name('conventions.filters');
        Route::get('/conventions/{id}', [EventsController::class, 'convention'])->whereNumber('id')->name('conventions.show');
        Route::get('/travelling', [EventsController::class, 'travelling'])->name('travelling');
        Route::get('/travelling/options', [EventsController::class, 'travellingOptions'])->name('travelling.options');
    });

    Route::middleware('throttle:public-captcha')->group(function () {
        Route::get('/captcha', [FormsController::class, 'captcha'])->name('captcha');
        Route::post('/captcha/check', [FormsController::class, 'checkCaptcha'])->name('captcha.check');
        Route::get('/convention/config', [FormsController::class, 'conventionConfig'])->name('convention.config');
        Route::get('/ai-artwork/config', [FormsController::class, 'analyzerConfig'])->name('ai-artwork.config');
    });

    Route::post('/ai-artwork/analyze', [FormsController::class, 'analyze'])->middleware('throttle:public-analyzer')->name('ai-artwork.analyze');

    Route::middleware('throttle:public-forms')->group(function () {
        Route::post('/contact', [FormsController::class, 'contact'])->name('contact');
        Route::post('/advertise', [FormsController::class, 'advertise'])->name('advertise');
        Route::post('/convention', [FormsController::class, 'convention'])->name('convention');
    });
});
