<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Services;

use App\Domain\Dashboard\Support\ShopClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard per-plan cards (admin: all artists, sales: their artists), as tattoome-next
 * billing/plan-stats. Without a range: artists currently on each plan. With a range: artists
 * whose plan overlapped it, new subscriptions and revenue inside it.
 */
final class PlanStats
{
    /** subscriptions.subscription_id of the free plan (trial / Limited Access). */
    private const LIMITED_PLAN_ID = 4;

    public function __construct(private readonly ShopClock $clock) {}

    /**
     * @param  list<int>|null  $artistIds  null = every artist
     * @return array<string, mixed>
     */
    public function build(?array $artistIds, ?string $from, ?string $to): array
    {
        $ranged = $from !== null || $to !== null;
        $ids = DB::table('users')->where('type', 'artist')
            ->when($artistIds !== null, fn ($q) => $q->whereIn('id', $artistIds ?: [0]))
            ->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $start = $from ? CarbonImmutable::parse($from, ShopClock::TZ)->startOfDay() : null;
        $end = $to ? CarbonImmutable::parse($to, ShopClock::TZ)->endOfDay() : $this->clock->now()->endOfDay();
        $now = $this->clock->now();

        $subs = DB::table('subscriptions')->whereIn('user_id', $ids ?: [0])
            ->when(
                $ranged,
                fn ($q) => $q->whereNotIn('status', ['Pending', 'Failed'])
                    ->whereRaw('COALESCE(subscription_date, created_at) <= ?', [$end])
                    ->when($start, fn ($q) => $q->where('expires_at', '>', $start)),
                fn ($q) => $q->where('is_plan_active', 1)->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', $now)),
            )
            ->get(['user_id', 'subscription_id', 'tier_state', 'created_at', 'amount_paid']);

        $revenue = DB::table('subscription_success_logs as l')->leftJoin('subscriptions as s', 's.id', '=', 'l.subscription_id')
            ->whereIn('l.user_id', $ids ?: [0])
            ->when($start, fn ($q) => $q->where('l.paid_at', '>=', $start))
            ->when($to, fn ($q) => $q->where('l.paid_at', '<=', $end))
            ->get(['l.amount_paid', 'l.plan_name', 's.subscription_id']);

        $quotesBy = DB::table('quotes')->whereIn('artist_id', $ids ?: [0])->where('isarchive', 0)
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $end))
            ->groupBy('artist_id')->pluck(DB::raw('COUNT(*)'), 'artist_id');

        $plans = DB::table('subscription_plan')->orderBy('price')->orderBy('id')->get(['id', 'name', 'price']);
        $planByName = $plans->mapWithKeys(fn (object $p) => [mb_strtolower((string) $p->name) => (int) $p->id]);

        $cards = $plans->map(function (object $p) use ($subs, $revenue, $quotesBy, $planByName, $ranged, $start, $to, $end): array {
            $rows = $subs->where('subscription_id', $p->id);
            $users = $rows->pluck('user_id')->unique();
            $startedIn = $ranged ? $rows->filter(fn ($r) => (! $start || $r->created_at >= $start) && (! $to || $r->created_at <= $end)) : collect();
            $money = $revenue->filter(fn ($r) => (int) ($r->subscription_id ?? $planByName[mb_strtolower((string) $r->plan_name)] ?? 0) === (int) $p->id)->sum('amount_paid');

            return [
                'id' => (int) $p->id,
                'name' => (string) $p->name,
                'price' => (float) $p->price,
                'artists' => $users->count(),
                'newSubscriptions' => $startedIn->pluck('user_id')->unique()->count(),
                'revenue' => round((float) $money, 2),
                'quotes' => (int) $users->sum(fn ($u) => (int) ($quotesBy[$u] ?? 0)),
                'split' => (int) $p->id === self::LIMITED_PLAN_ID ? [
                    'trial' => $rows->filter(fn ($r) => $r->tier_state !== 'tier_l')->pluck('user_id')->unique()->count(),
                    'limited' => $rows->where('tier_state', 'tier_l')->pluck('user_id')->unique()->count(),
                ] : null,
            ];
        })->values();

        $onPlan = $subs->pluck('user_id')->unique()->count();
        $paidPlanIds = $plans->filter(fn ($p) => (float) $p->price > 0 && (int) $p->id !== self::LIMITED_PLAN_ID)->pluck('id')->map(fn ($id) => (int) $id);

        return [
            'range' => ['from' => $from, 'to' => $to, 'asOf' => $ranged ? ($to ?? $this->clock->now()->toDateString()) : $this->clock->now()->toDateString()],
            'plans' => $cards->all(),
            'totals' => [
                'artists' => count($ids),
                'onPlan' => $onPlan,
                'noPlan' => max(0, count($ids) - $onPlan),
                'revenue' => round((float) $cards->sum('revenue'), 2),
                'paidArtists' => $subs->filter(fn ($s) => $paidPlanIds->contains((int) $s->subscription_id))->pluck('user_id')->unique()->count(),
            ],
        ];
    }
}
