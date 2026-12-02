<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchHit;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Domain\Spa\Enums\PanelRole;
use App\Models\Spa\Search\SearchableQuote;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** A customer's own quotes by design, artist or #id. */
final class MyQuotesGroup extends IndexedGroup
{
    public function type(): SearchScope
    {
        return SearchScope::Quotes;
    }

    public function visible(SearchContext $ctx): bool
    {
        return $ctx->role === PanelRole::Customer;
    }

    protected function label(SearchContext $ctx): string
    {
        return 'My quotes';
    }

    protected function indexModel(): string
    {
        return SearchableQuote::class;
    }

    protected function indexFilter(SearchContext $ctx): string
    {
        return "customer_id = {$ctx->userId}";
    }

    protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        return $this->base($ctx)->where(function (Builder $w) use ($term): void {
            $w->where('q.design_name', 'like', $term->like())->orWhere('ar.name', 'like', $term->like());
            if ($term->id !== null) {
                $w->orWhere('q.id', $term->id);
            }
        })->orderByDesc('q.id')->limit($take)->pluck('q.id')->map(fn ($id): int => (int) $id)->all();
    }

    protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array
    {
        return $this->base($ctx)->whereIn('q.id', $ids)->get(['q.id', 'q.design_name', 'q.status', 'ar.name as artist'])
            ->map(fn (object $x): SearchHit => new SearchHit(
                id: (int) $x->id,
                title: $x->design_name ?: "Quote #{$x->id}",
                href: "/account/quotes/{$x->id}",
                subtitle: $this->join(["Quote #{$x->id}", $x->artist]),
                status: $x->status,
            ))->all();
    }

    private function base(SearchContext $ctx): Builder
    {
        return DB::table('quotes as q')->leftJoin('users as ar', 'ar.id', '=', 'q.artist_id')->where('q.user_id', $ctx->userId);
    }
}
