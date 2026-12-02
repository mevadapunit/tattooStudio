<?php

declare(strict_types=1);

namespace App\Domain\Search\Services;

use App\Domain\Search\DTOs\SearchTerm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Scout\Searchable;
use Meilisearch\Endpoints\Indexes;
use Throwable;

/**
 * Meilisearch through Laravel Scout. When Scout isn't on Meilisearch or the server is down,
 * available() is false and the search groups fall back to their database queries.
 */
final class SearchIndex
{
    private const HEALTH_KEY = 'spa-search:meili-up';

    public function available(): bool
    {
        if (config('scout.driver') !== 'meilisearch') {
            return false;
        }

        return (bool) Cache::remember(self::HEALTH_KEY, 30, function (): bool {
            try {
                return Http::timeout(1)->connectTimeout(1)
                    ->get(rtrim((string) config('scout.meilisearch.host'), '/').'/health')
                    ->successful();
            } catch (Throwable) {
                return false;
            }
        });
    }

    /**
     * Matching primary keys, best first, or null when the index can't answer (caller falls back).
     *
     * @param  class-string<Model>  $model  a model using Searchable
     * @return list<int>|null
     */
    public function keys(string $model, SearchTerm $term, ?string $filter, int $take): ?array
    {
        if (! $this->available() || ! in_array(Searchable::class, class_uses_recursive($model), true)) {
            return null;
        }

        try {
            $raw = $model::search($term->text, function (Indexes $index, string $query, array $options) use ($filter, $take) {
                $options['limit'] = $take;
                $options['attributesToRetrieve'] = ['id'];
                if ($filter !== null) {
                    $options['filter'] = $filter;
                }

                return $index->rawSearch($query, $options);
            })->raw();
        } catch (Throwable $e) {
            Log::warning('Global search: Meilisearch query failed, using the database.', ['model' => $model, 'error' => $e->getMessage()]);
            Cache::put(self::HEALTH_KEY, false, 30);

            return null;
        }

        return array_values(array_map(fn (array $hit): int => (int) $hit['id'], $raw['hits'] ?? []));
    }

    /** `field IN [1,2]` (never an empty list, which Meilisearch rejects). */
    public static function in(string $field, array $ids): string
    {
        $ids = array_values(array_unique(array_map('intval', $ids))) ?: [0];

        return sprintf('%s IN [%s]', $field, implode(',', $ids));
    }
}
