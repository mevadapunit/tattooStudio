<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchHit;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Models\Spa\Search\SearchableQuote;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Quotes by design, booking code, placement, customer or #id (not for the front desk). */
final class QuotesGroup extends ScopedRecordGroup
{
    public function type(): SearchScope
    {
        return SearchScope::Quotes;
    }

    public function visible(SearchContext $ctx): bool
    {
        return $ctx->isPanel() && ! $ctx->studioAdmin;
    }

    protected function label(SearchContext $ctx): string
    {
        return 'Quotes';
    }

    protected function indexModel(): string
    {
        return SearchableQuote::class;
    }

    protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        $customerIds = $this->matchingCustomerIds($term, $ctx);
        $q = DB::table('quotes as q')->where(function (Builder $w) use ($term, $customerIds): void {
            $w->where('q.design_name', 'like', $term->like())->orWhere('q.booking_identifier', 'like', $term->like())
                ->orWhere('q.placement', 'like', $term->like())->orWhere('q.front_back_view', 'like', $term->like());
            if ($customerIds !== []) {
                $w->orWhereIn('q.user_id', $customerIds);
            }
            if ($term->id !== null) {
                $w->orWhere('q.id', $term->id);
            }
        });

        return $this->scoped($q, 'q.artist_id', $ctx)->orderByDesc('q.id')->limit($take)->pluck('q.id')->map(fn ($id): int => (int) $id)->all();
    }

    protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array
    {
        $q = DB::table('quotes as q')->leftJoin('users as c', 'c.id', '=', 'q.user_id')->leftJoin('users as ar', 'ar.id', '=', 'q.artist_id')->whereIn('q.id', $ids);

        return $this->scoped($q, 'q.artist_id', $ctx)
            ->get(['q.id', 'q.design_name', 'q.status', 'q.provide_price', 'q.created_at', 'c.name as customer', 'ar.name as artist'])
            ->map(fn (object $x): SearchHit => new SearchHit(
                id: (int) $x->id,
                title: ($x->customer ?: 'Customer').' · '.($x->design_name ?: "Quote #{$x->id}"),
                href: "{$ctx->panel()}/quotes/{$x->id}",
                subtitle: $this->join(["Quote #{$x->id}", $x->created_at ? 'Requested '.$this->day($x->created_at) : null, $ctx->multiArtist() ? $x->artist : null]),
                status: $x->status,
                meta: $this->money($x->provide_price),
                matched: $term->isId($x->id) ? 'Quote ID' : null,
                rank: $term->isId($x->id) ? 100 : 0,
            ))->all();
    }
}
