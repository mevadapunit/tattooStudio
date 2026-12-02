<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\Contracts\SearchGroupProvider;
use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchGroup;
use App\Domain\Search\DTOs\SearchHit;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Services\SearchIndex;

/**
 * A result group: candidate ids come from Meilisearch (filtered to what the user may see) or,
 * when the index is unavailable or the group isn't indexed, from a scoped database query.
 * Numbers (ids, phones) also run the database query so exact matches are never missed.
 * present() then loads those rows and builds the hits.
 */
abstract class IndexedGroup implements SearchGroupProvider
{
    public function __construct(protected readonly SearchIndex $index) {}

    abstract protected function label(SearchContext $ctx): string;

    /** @return class-string|null the Searchable model of this group, null = database only */
    protected function indexModel(): ?string
    {
        return null;
    }

    protected function indexFilter(SearchContext $ctx): ?string
    {
        return null;
    }

    /** @return list<int> matching ids, best first */
    abstract protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array;

    /**
     * @param  list<int>  $ids
     * @return list<SearchHit> in any order (search() keeps the candidate order, then ranks)
     */
    abstract protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array;

    final public function search(SearchTerm $term, SearchContext $ctx, int $take): ?SearchGroup
    {
        $ids = $this->candidates($term, $ctx, $take);
        if ($ids === []) {
            return null;
        }
        $order = array_flip($ids);
        $hits = $this->present($ids, $term, $ctx);
        usort($hits, fn (SearchHit $a, SearchHit $b): int => [$b->rank, $order[$a->id] ?? PHP_INT_MAX] <=> [$a->rank, $order[$b->id] ?? PHP_INT_MAX]);

        return $hits === [] ? null : new SearchGroup($this->type(), $this->label($ctx), $hits);
    }

    /** @return list<int> */
    private function candidates(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        $model = $this->indexModel();
        $indexed = $model !== null ? $this->index->keys($model, $term, $this->indexFilter($ctx), $take) : null;
        if ($indexed === null) {
            return $this->databaseIds($term, $ctx, $take);
        }
        if ($term->isNumeric()) {
            $indexed = array_merge($this->databaseIds($term, $ctx, $take), $indexed);
        }

        return array_slice(array_values(array_unique($indexed)), 0, $take);
    }

    /** "$1,234.00" or null. */
    protected function money(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : '$'.number_format((float) $value, 2);
    }

    protected function day(mixed $value): ?string
    {
        return $value ? substr((string) $value, 0, 10) : null;
    }

    /** Shop wall-clock stamp without offset, as every SPA date ("2026-11-30T14:00:00"). */
    protected function stamp(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }
        $t = strtotime((string) $value);

        return $t === false ? null : date('Y-m-d\TH:i:s', $t);
    }

    /** @param iterable<string|null> $parts */
    protected function join(iterable $parts): ?string
    {
        $text = implode(' · ', array_filter(is_array($parts) ? $parts : iterator_to_array($parts), fn ($p) => $p !== null && $p !== ''));

        return $text === '' ? null : $text;
    }
}
