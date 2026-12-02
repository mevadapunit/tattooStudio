<?php

declare(strict_types=1);

namespace App\Providers\Spa;

use App\Domain\Customer\Services\BodyZones;
use Illuminate\Support\ServiceProvider;

/** Customer portal module: per-request body-zone lookup cache. */
final class CustomerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(BodyZones::class);
    }
}
