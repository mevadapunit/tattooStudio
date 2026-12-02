<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchHit;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Domain\Spa\Enums\PanelRole;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Subscriptions by artist name / email, plan name or subscription id (admin only). */
final class SubscriptionsGroup extends IndexedGroup
{
    public function type(): SearchScope
    {
        return SearchScope::Subscriptions;
    }

    public function visible(SearchContext $ctx): bool
    {
        return $ctx->role === PanelRole::Admin;
    }

    protected function label(SearchContext $ctx): string
    {
        return 'Subscriptions';
    }

    protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        return DB::table('subscriptions')->join('users', 'users.id', '=', 'subscriptions.user_id')
            ->where(function (Builder $w) use ($term): void {
                $w->where('users.name', 'like', $term->like())->orWhere('users.email', 'like', $term->like())
                    ->orWhere('subscriptions.plan_name', 'like', $term->like());
                if ($term->id !== null) {
                    $w->orWhere('subscriptions.id', $term->id);
                }
            })
            ->orderByDesc('subscriptions.id')->limit($take)->pluck('subscriptions.id')->map(fn ($id): int => (int) $id)->all();
    }

    protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array
    {
        return DB::table('subscriptions')->join('users', 'users.id', '=', 'subscriptions.user_id')->whereIn('subscriptions.id', $ids)
            ->get(['subscriptions.id', 'subscriptions.plan_name', 'subscriptions.is_plan_active', 'subscriptions.expires_at', 'subscriptions.amount_paid', 'users.id as uid', 'users.name'])
            ->map(fn (object $s): SearchHit => new SearchHit(
                id: (int) $s->id,
                title: "{$s->name} · ".($s->plan_name ?: 'Plan'),
                href: "/admin/subscriptions/{$s->uid}",
                subtitle: $s->expires_at ? 'Expires '.$this->day($s->expires_at) : null,
                status: $s->is_plan_active ? 'ACTIVE' : 'INACTIVE',
                meta: $this->money($s->amount_paid),
                matched: $term->isId($s->id) ? 'Subscription ID' : null,
                rank: $term->isId($s->id) ? 100 : 0,
            ))->all();
    }
}
