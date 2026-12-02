<?php

declare(strict_types=1);

namespace App\Providers\Spa;

use App\Models\AdvertiseHere;
use App\Models\ContactUs;
use App\Policies\AdvertiseHerePolicy;
use App\Policies\ContactUsPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Public website module: policies for the admin inboxes of its forms (Admin › Contact, Admin › Advertise). */
final class PublicSiteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(ContactUs::class, ContactUsPolicy::class);
        Gate::policy(AdvertiseHere::class, AdvertiseHerePolicy::class);
    }
}
