<?php

declare(strict_types=1);

namespace App\Providers\Spa;

use App\Models\ArtistAccountRequest;
use App\Models\ArtistAgreement;
use App\Models\Customers;
use App\Models\Referral;
use App\Policies\ArtistAccountRequestPolicy;
use App\Policies\ArtistAgreementPolicy;
use App\Policies\ArtistFormPolicy;
use App\Policies\ArtistPolicy;
use App\Policies\CustomersPolicy;
use App\Policies\ReferralPolicy;
use App\Policies\SalesPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * People area wiring (artists, sales team, customers, referrals, the artist's own account):
 * policies and bindings. Each part registers its policies in its own method.
 */
final class PeopleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerArtistPolicies();
        $this->registerArtistFormPolicies();
        $this->registerCustomerPolicies();
        $this->registerAccountPolicies();
    }

    private function registerArtistPolicies(): void
    {
        // Artists list/detail/report/requests, sales team.
        Gate::policy(ArtistAccountRequest::class, ArtistAccountRequestPolicy::class);
        foreach (['viewAny', 'manage', 'delete', 'report'] as $ability) {
            Gate::define("people.artists.{$ability}", [ArtistPolicy::class, $ability]);
        }
        Gate::define('people.sales.manage', [SalesPolicy::class, 'manage']);
    }

    private function registerArtistFormPolicies(): void
    {
        // Artist create/edit form and the artist's own profile.
        Gate::define('artist-form.create', [ArtistFormPolicy::class, 'create']);
        Gate::define('artist-form.update', [ArtistFormPolicy::class, 'update']);
        Gate::define('artist-form.edit-own', [ArtistFormPolicy::class, 'editOwn']);
        Gate::define('artist-form.tools', [ArtistFormPolicy::class, 'useTools']);
    }

    private function registerCustomerPolicies(): void
    {
        // Customers and referrals.
        Gate::policy(Customers::class, CustomersPolicy::class);
        Gate::policy(Referral::class, ReferralPolicy::class);
    }

    private function registerAccountPolicies(): void
    {
        // License agreement and account hold.
        Gate::policy(ArtistAgreement::class, ArtistAgreementPolicy::class);
    }
}
