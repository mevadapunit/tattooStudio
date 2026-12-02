<?php

declare(strict_types=1);

namespace App\Providers\Spa;

use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\Subscription;
use App\Policies\SubscriptionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Billing area wiring: one presenter per request, the subscription policy. */
final class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SubscriptionPresenter::class);
    }

    public function boot(): void
    {
        Gate::policy(Subscription::class, SubscriptionPolicy::class);
    }
}
