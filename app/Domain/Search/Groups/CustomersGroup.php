<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Domain\Search\Queries\UserMatch;
use App\Domain\Search\Queries\VisibleCustomers;
use App\Domain\Search\Services\SearchIndex;
use App\Domain\Search\Services\UserHits;
use App\Domain\Spa\Enums\PanelRole;
use App\Models\Spa\Search\SearchableUser;

/**
 * Customers and walk-ins the panel user may see. The front desk and Limited Access artists have
 * no customer pages, so their hits open the walk-ins list filtered by the name.
 */
final class CustomersGroup extends IndexedGroup
{
    public function __construct(
        SearchIndex $index,
        private readonly UserMatch $match,
        private readonly UserHits $hits,
        private readonly VisibleCustomers $customers,
    ) {
        parent::__construct($index);
    }

    public function type(): SearchScope
    {
        return SearchScope::Customers;
    }

    public function visible(SearchContext $ctx): bool
    {
        return $ctx->isPanel();
    }

    protected function label(SearchContext $ctx): string
    {
        return match (true) {
            $ctx->role === PanelRole::Admin => 'Customers',
            $ctx->noClientPages() => 'Walk-ins & customers',
            default => 'Customers',
        };
    }

    protected function indexModel(): string
    {
        return SearchableUser::class;
    }

    protected function indexFilter(SearchContext $ctx): string
    {
        return $this->customers->filter($ctx);
    }

    protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        return $this->match->apply($this->customers->query($ctx), $term)
            ->orderByDesc('users.id')->limit($take)->pluck('users.id')->map(fn ($id): int => (int) $id)->all();
    }

    protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array
    {
        // Re-check visibility in the database: the index may lag behind a deleted link.
        $base = $ctx->role === PanelRole::Admin ? '/admin/customers' : '/studio/customers';

        return $this->customers->query($ctx)->whereIn('users.id', $ids)->get(['users.*'])
            ->map(fn (object $u) => $this->hits->hit(
                $u,
                $ctx->noClientPages() ? '/studio/walk-ins?q='.rawurlencode((string) $u->name) : "{$base}/{$u->id}",
                $term,
                (int) $u->walkin === 1 ? 'Walk-in' : null,
            ))->all();
    }
}
