<?php

declare(strict_types=1);

namespace App\Providers\Spa;

use App\Models\Spa\Site\SitePage;
use App\Policies\SitePagePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Site pages module: the SitePage policy. */
final class SiteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(SitePage::class, SitePagePolicy::class);
    }
}
