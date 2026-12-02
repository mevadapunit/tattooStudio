<?php

declare(strict_types=1);

namespace App\Providers\Spa;

use App\Domain\Bookings\Services\ConsentLinks;
use App\Models\Spa\Reviews\CustomerReview;
use App\Policies\CustomerReviewPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Bookings area wiring: signed consent links keyed by APP_KEY, the reviews policy. */
final class BookingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ConsentLinks::class, fn () => new ConsentLinks((string) config('app.key')));
    }

    public function boot(): void
    {
        Gate::policy(CustomerReview::class, CustomerReviewPolicy::class);
    }
}
