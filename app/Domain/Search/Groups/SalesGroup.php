<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Domain\Search\Queries\UserMatch;
use App\Domain\Search\Services\SearchIndex;
use App\Domain\Search\Services\UserHits;
use App\Domain\Spa\Enums\PanelRole;
use App\Models\Spa\Search\SearchableUser;
use Illuminate\Support\Facades\DB;

/** Sales team members (admin only). */
final class SalesGroup extends IndexedGroup
{
    public function __construct(SearchIndex $index, private readonly UserMatch $match, private readonly UserHits $hits)
    {
        parent::__construct($index);
    }

    public function type(): SearchScope
    {
        return SearchScope::Sales;
    }

    public function visible(SearchContext $ctx): bool
    {
        return $ctx->role === PanelRole::Admin;
    }

    protected function label(SearchContext $ctx): string
    {
        return 'Sales team';
    }

    protected function indexModel(): string
    {
        return SearchableUser::class;
    }

    protected function indexFilter(SearchContext $ctx): string
    {
        return 'type = sales';
    }

    protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        return $this->match->apply(DB::table('users')->where('users.type', 'sales'), $term)
            ->orderByDesc('users.id')->limit($take)->pluck('users.id')->map(fn ($id): int => (int) $id)->all();
    }

    protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array
    {
        return DB::table('users')->whereIn('id', $ids)->get()
            ->map(fn (object $u) => $this->hits->hit($u, "/admin/sales/{$u->id}", $term))->all();
    }
}
