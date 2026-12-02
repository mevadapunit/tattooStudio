<?php

declare(strict_types=1);

namespace App\Providers\Spa;

use App\Domain\Search\Services\SearchIndex;
use App\Domain\Search\Services\SearchIndexSync;
use App\Models\Appointment;
use App\Models\Artwork;
use App\Models\PaymentModel;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\ServiceProvider;

/**
 * Global search wiring: one SearchIndex per request (it caches the Meilisearch health check) and
 * index sync for the models other modules save (App\Models\*), so the ⌘K index stays current
 * without touching those models.
 */
final class SearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SearchIndex::class);
    }

    public function boot(): void
    {
        foreach ([User::class, Appointment::class, Quote::class, PaymentModel::class, Artwork::class] as $model) {
            $model::saved(fn ($m) => $this->app->make(SearchIndexSync::class)->saved($m));
            $model::deleted(fn ($m) => $this->app->make(SearchIndexSync::class)->deleted($m));
        }
    }
}
