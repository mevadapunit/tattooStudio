<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Queries\UserMatch;
use App\Domain\Search\Queries\VisibleCustomers;
use App\Domain\Search\Services\SearchIndex;
use Illuminate\Database\Query\Builder;

/** Records owned by an artist (appointments, quotes, payments, artworks), scoped to the panel user's artists. */
abstract class ScopedRecordGroup extends IndexedGroup
{
    public function __construct(
        SearchIndex $index,
        protected readonly UserMatch $match,
        protected readonly VisibleCustomers $customers,
    ) {
        parent::__construct($index);
    }

    protected function indexFilter(SearchContext $ctx): ?string
    {
        return $ctx->artistIds === null ? null : SearchIndex::in('artist_id', $ctx->artistIds);
    }

    protected function scoped(Builder $q, string $column, SearchContext $ctx): Builder
    {
        return $ctx->artistIds === null ? $q : $q->whereIn($column, $ctx->artistIds ?: [0]);
    }

    /** @return list<int> customers visible to the user whose name, email, phone… match */
    protected function matchingCustomerIds(SearchTerm $term, SearchContext $ctx): array
    {
        return $this->match->apply($this->customers->query($ctx), $term)->limit(200)->pluck('users.id')->map(fn ($id): int => (int) $id)->all();
    }
}
