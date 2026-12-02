<?php

declare(strict_types=1);

use App\Http\Controllers\Spa\Site\JokeController;
use App\Http\Controllers\Spa\Site\PublicSiteController;
use App\Http\Controllers\Spa\Site\SiteChromeController;
use App\Http\Controllers\Spa\Site\SiteMediaController;
use App\Http\Controllers\Spa\Site\SitePagesController;
use App\Http\Controllers\Spa\Site\SiteSectionTemplatesController;
use Illuminate\Support\Facades\Route;

// Module: site (the tattoome.net website pages and Admin › Site pages).
Route::prefix('site')->name('site.')->group(function () {
    // The website (public).
    Route::middleware('throttle:300,1')->group(function () {
        Route::get('/pages/by-path', [PublicSiteController::class, 'byPath'])->name('by-path');
        Route::get('/pages/paths', [PublicSiteController::class, 'paths'])->name('paths');
        Route::get('/chrome', [PublicSiteController::class, 'chrome'])->name('chrome');
    });
    Route::get('/joke/captcha', [JokeController::class, 'captcha'])->middleware('throttle:30,1')->name('joke.captcha');
    Route::post('/joke', [JokeController::class, 'store'])->middleware('throttle:10,1')->name('joke');

    // Admin › Site pages.
    Route::middleware('spa.auth:ADMIN')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/pages', [SitePagesController::class, 'index'])->name('index');
        Route::post('/pages', [SitePagesController::class, 'store'])->name('store');
        Route::get('/pages/counts', [SitePagesController::class, 'counts'])->name('counts');
        Route::get('/pages/links', [SitePagesController::class, 'links'])->name('links');
        Route::get('/pages/{id}', [SitePagesController::class, 'show'])->whereNumber('id')->name('show');
        Route::put('/pages/{id}', [SitePagesController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('/pages/{id}/status', [SitePagesController::class, 'status'])->whereNumber('id')->name('status');
        Route::delete('/pages/{id}', [SitePagesController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::get('/pages/{id}/revisions', [SitePagesController::class, 'revisions'])->whereNumber('id')->name('revisions');
        Route::get('/pages/{id}/revisions/{revId}', [SitePagesController::class, 'revision'])->whereNumber(['id', 'revId'])->name('revision');
        Route::delete('/pages/{id}/redirects', [SitePagesController::class, 'deleteRedirect'])->whereNumber('id')->name('redirect-delete');

        Route::get('/chrome', [SiteChromeController::class, 'show'])->name('chrome');
        Route::put('/chrome', [SiteChromeController::class, 'update'])->name('chrome-save');
        Route::delete('/chrome', [SiteChromeController::class, 'destroy'])->name('chrome-reset');
        Route::post('/chrome/footer-page', [SiteChromeController::class, 'footerPage'])->name('footer-page');

        Route::get('/templates', [SiteSectionTemplatesController::class, 'index'])->name('templates');
        Route::post('/templates', [SiteSectionTemplatesController::class, 'store'])->middleware('throttle:30,1')->name('template-store');
        Route::delete('/templates/{id}', [SiteSectionTemplatesController::class, 'destroy'])->name('template-destroy');

        Route::get('/media', [SiteMediaController::class, 'index'])->name('media');
        Route::post('/media', [SiteMediaController::class, 'store'])->middleware('throttle:60,1')->name('media-upload');
    });
});
