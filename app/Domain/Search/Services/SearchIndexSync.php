<?php

declare(strict_types=1);

namespace App\Domain\Search\Services;

use App\Models\Appointment;
use App\Models\Artwork;
use App\Models\PaymentModel;
use App\Models\Quote;
use App\Models\Spa\Search\SearchableAppointment;
use App\Models\Spa\Search\SearchableArtwork;
use App\Models\Spa\Search\SearchablePayment;
use App\Models\Spa\Search\SearchableQuote;
use App\Models\Spa\Search\SearchableUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mirrors saves and deletes of the app's models into the search index. A booking or quote also
 * refreshes its customer (their `artist_ids` decide which artists can find them).
 * Never breaks the save: when Meilisearch is down the change is skipped (reindex catches up).
 */
final class SearchIndexSync
{
    /** @var array<class-string<Model>, class-string<Model>> */
    private const MAP = [
        User::class => SearchableUser::class,
        Appointment::class => SearchableAppointment::class,
        Quote::class => SearchableQuote::class,
        PaymentModel::class => SearchablePayment::class,
        Artwork::class => SearchableArtwork::class,
    ];

    public function __construct(private readonly SearchIndex $index) {}

    public function saved(Model $model): void
    {
        $this->safely(function () use ($model): void {
            $this->push($model);
            if (($model instanceof Appointment || $model instanceof Quote) && $model->user_id) {
                $this->push(User::query()->find($model->user_id));
            }
        });
    }

    public function deleted(Model $model): void
    {
        $this->safely(function () use ($model): void {
            $class = $this->searchableFor($model);
            if ($class !== null) {
                (new $class)->forceFill(['id' => $model->getKey()])->unsearchable();
            }
        });
    }

    private function push(?Model $model): void
    {
        $class = $model ? $this->searchableFor($model) : null;
        if ($class === null) {
            return;
        }
        $searchable = $class::query()->find($model->getKey());
        if ($searchable === null) {
            return;
        }
        $searchable->shouldBeSearchable() ? $searchable->searchable() : $searchable->unsearchable();
    }

    /** @return class-string<Model>|null */
    private function searchableFor(Model $model): ?string
    {
        foreach (self::MAP as $base => $searchable) {
            if ($model instanceof $searchable) {
                return null; // already a Searchable model: Scout syncs it itself
            }
        }
        foreach (self::MAP as $base => $searchable) {
            if ($model instanceof $base) {
                return $searchable;
            }
        }

        return null;
    }

    private function safely(callable $fn): void
    {
        if (! $this->index->available()) {
            return;
        }
        try {
            $fn();
        } catch (Throwable $e) {
            Log::warning('Search index sync skipped.', ['error' => $e->getMessage()]);
        }
    }
}
