<?php

use App\Http\Controllers\Spa\Showcase\ArtworkController;
use App\Http\Controllers\Spa\Showcase\BannerController;
use App\Http\Controllers\Spa\Showcase\CarouselController;
use App\Http\Controllers\Spa\Showcase\ShowcaseController;
use App\Http\Controllers\Spa\Showcase\SocialController;
use Illuminate\Support\Facades\Route;

// Module: showcase (artworks, banners, carousel, Meta settings). ADMIN all, SALES their artists, ARTIST own.
Route::middleware('spa.auth:ADMIN,SALES,ARTIST')->prefix('showcase')->name('showcase.')->group(function () {
    Route::get('/options', [ShowcaseController::class, 'options'])->name('options');
    Route::get('/customers', [ShowcaseController::class, 'customers'])->name('customers');

    Route::get('/artworks', [ArtworkController::class, 'index'])->name('artworks.index');
    Route::get('/artworks/defaults', [ArtworkController::class, 'defaults'])->name('artworks.defaults');
    Route::get('/artworks/meta-check', [ArtworkController::class, 'metaCheck'])->name('artworks.meta-check');
    Route::post('/artworks', [ArtworkController::class, 'store'])->middleware('throttle:20,1')->name('artworks.store');
    Route::get('/artworks/{id}', [ArtworkController::class, 'show'])->whereNumber('id')->name('artworks.show');
    Route::post('/artworks/{id}', [ArtworkController::class, 'update'])->whereNumber('id')->name('artworks.update');
    Route::delete('/artworks/{id}', [ArtworkController::class, 'destroy'])->whereNumber('id')->name('artworks.destroy');

    foreach (['banners' => BannerController::class, 'carousel' => CarouselController::class] as $path => $controller) {
        Route::get("/{$path}", [$controller, 'index'])->name("{$path}.index");
        Route::post("/{$path}", [$controller, 'store'])->name("{$path}.store");
        Route::post("/{$path}/{id}", [$controller, 'update'])->whereNumber('id')->name("{$path}.update");
        Route::delete("/{$path}/{id}", [$controller, 'destroy'])->whereNumber('id')->name("{$path}.destroy");
    }
});

Route::middleware('spa.auth:ARTIST')->prefix('showcase/social')->name('showcase.social.')->group(function () {
    Route::get('/', [SocialController::class, 'show'])->name('show');
    Route::put('/', [SocialController::class, 'update'])->middleware('throttle:10,1')->name('update');
});
