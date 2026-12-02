<?php

declare(strict_types=1);

use App\Http\Controllers\Spa\Search\SearchController;
use Illuminate\Support\Facades\Route;

// Global search (header box + ⌘K). Every role; the front desk too (appointments + walk-ins only).
Route::get('/search', SearchController::class)->middleware(['spa.auth:desk', 'throttle:120,1'])->name('search');
