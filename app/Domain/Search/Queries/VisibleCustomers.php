<?php

declare(strict_types=1);

namespace App\Domain\Search\Queries;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\Services\SearchIndex;
use App\Domain\Spa\Enums\PanelRole;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Customers (walk-ins included) a panel user may see: admin → all; artists and sales → customers
 * linked to their artists (conversions, bookings, quotes, created by), sales also their own.
 */
final class VisibleCustomers
{
    public function query(SearchContext $ctx): Builder
    {
        $q = DB::table('users')->where('users.type', 'customer');
        if ($ctx->artistIds === null) {
            return $q;
        }
        $ids = $ctx->artistIds ?: [0];

        return $q->where(function (Builder $w) use ($ids, $ctx): void {
            $w->whereIn('users.id', fn (Builder $s) => $s->select('user_id')->from('customer_conversions')->whereIn('artist_id', $ids))
                ->orWhereIn('users.id', fn (Builder $s) => $s->select('user_id')->from('appointments')->whereIn('artist_id', $ids))
                ->orWhereIn('users.id', fn (Builder $s) => $s->select('user_id')->from('quotes')->whereIn('artist_id', $ids))
                ->orWhereIn('users.created_by', $ids);
            if ($ctx->role === PanelRole::Sales) {
                $w->orWhere('users.created_by', $ctx->userId);
            }
        });
    }

    /** The same rule as a Meilisearch filter on the users index. */
    public function filter(SearchContext $ctx): string
    {
        if ($ctx->artistIds === null) {
            return 'type = customer';
        }
        $by = $ctx->artistIds;
        if ($ctx->role === PanelRole::Sales) {
            $by[] = $ctx->userId;
        }

        return sprintf('type = customer AND (%s OR %s)', SearchIndex::in('artist_ids', $ctx->artistIds), SearchIndex::in('created_by', $by));
    }
}
