<?php

declare(strict_types=1);

namespace App\Providers\Spa;

use App\Domain\Money\Services\ArtistSettings;
use App\Models\ExpenseModel;
use App\Models\PaymentModel;
use App\Policies\ExpensePolicy;
use App\Policies\PaymentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Money area wiring: one artist-settings cache per request, the payment and expense policies. */
final class MoneyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ArtistSettings::class);
    }

    public function boot(): void
    {
        Gate::policy(PaymentModel::class, PaymentPolicy::class);
        Gate::policy(ExpenseModel::class, ExpensePolicy::class);
    }
}
