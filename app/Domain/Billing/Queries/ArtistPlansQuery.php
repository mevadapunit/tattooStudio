<?php

declare(strict_types=1);

namespace App\Domain\Billing\Queries;

use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Artists with their current plan (Admin › Subscriptions cards, Sales › my artists' plans).
 * Filters: q (name, email, username), tab all|manual, plan (plan id or "none").
 */
final class ArtistPlansQuery
{
    public function __construct(private readonly SubscriptionPresenter $present) {}

    /** Every artist that can hold a plan (not on account hold, not the system user). */
    public function artists(?string $search = null): Builder
    {
        return User::query()
            ->where('type', 'artist')
            ->where(fn (Builder $q) => $q->whereNull('account_hold')->orWhere('account_hold', '!=', 1))
            ->where('id', '!=', 1)
            ->when($search, fn (Builder $q, string $s) => $q->where(fn (Builder $w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%")));
    }

    public function filtered(Builder $artists, string $tab, ?string $plan): Builder
    {
        $today = $this->present->today()->toDateString();

        return $artists
            ->when($tab === 'manual', fn (Builder $q) => $q->whereHas('subscription', fn (Builder $s) => $s->where('is_admin_assigned', 1)))
            ->when($plan !== null && ctype_digit($plan), fn (Builder $q) => $q->whereHas('subscription', fn (Builder $s) => $s->where('subscription_id', (int) $plan)->where('expires_at', '>', $today)))
            ->when($plan === 'none', fn (Builder $q) => $q->whereDoesntHave('subscription', fn (Builder $s) => $s->where('expires_at', '>', $today)))
            ->with('subscription');
    }

    /**
     * Sales tab counts: all, per current plan, and no plan.
     *
     * @param  list<array{id:int, name:string}>  $plans
     * @return array{all:int, none:int, plans: list<array{id:int, name:string, count:int}>}
     */
    public function planCounts(Builder $base, array $plans): array
    {
        $today = $this->present->today()->toDateString();

        return [
            'all' => (clone $base)->count(),
            'none' => (clone $base)->whereDoesntHave('subscription', fn (Builder $s) => $s->where('expires_at', '>', $today))->count(),
            'plans' => array_map(fn (array $p): array => $p + [
                'count' => (clone $base)->whereHas('subscription', fn (Builder $s) => $s->where('subscription_id', $p['id'])->where('expires_at', '>', $today))->count(),
            ], $plans),
        ];
    }

    /** @return array{all:int, manual:int} */
    public function counts(?string $search, ?Builder $base = null): array
    {
        $base ??= $this->artists($search);

        return [
            'all' => (clone $base)->count(),
            'manual' => (clone $base)->whereHas('subscription', fn (Builder $s) => $s->where('is_admin_assigned', 1))->count(),
        ];
    }
}
