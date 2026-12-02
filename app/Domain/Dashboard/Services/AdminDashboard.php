<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Services;

use App\Domain\Dashboard\DTOs\Kpi;
use App\Domain\Dashboard\Queries\MonthlySeries;
use App\Domain\Dashboard\Support\Bookings;
use App\Domain\Dashboard\Support\ShopClock;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Support\Facades\DB;

/** Admin home: platform KPIs, sign-up and subscription-revenue trends, newest artists. */
final class AdminDashboard
{
    public function __construct(private readonly ShopClock $clock, private readonly MonthlySeries $series) {}

    /** @return array<string, mixed> */
    public function build(): array
    {
        $now = $this->clock->now();
        $artists = DB::table('users')->where('type', 'artist');
        $activeSubs = DB::table('subscriptions')->where('is_plan_active', 1);

        $kpis = [
            new Kpi('artists', 'Artists', (clone $artists)->count(), (clone $artists)->where('status', 1)->where('account_hold', '!=', 1)->count().' active'),
            new Kpi('customers', 'Customers', DB::table('users')->where('type', 'customer')->count()),
            new Kpi('subscriptions', 'Active subscriptions', (clone $activeSubs)->count(), '$'.number_format((float) (clone $activeSubs)->sum('amount_paid'), 2, '.', '').' current cycle'),
            new Kpi('quotes', 'Quotes this month', DB::table('quotes')->where('created_at', '>=', $now->startOfMonth())->count()),
            new Kpi('upcoming', 'Upcoming appointments', Bookings::live(DB::table('appointments')->where('start_datetime', '>=', $now))->count()),
            new Kpi('requests', 'Artist requests', DB::table('artist_account_requests')->count()),
        ];

        return [
            'kpis' => array_map(fn (Kpi $k): array => $k->toArray(), $kpis),
            'trend' => [
                'growth' => $this->series->build(
                    DB::table('users')->whereIn('type', ['artist', 'customer']),
                    'created_at',
                    ["SUM(type = 'artist')", "SUM(type = 'customer')"],
                    ['artists', 'customers'],
                ),
                'revenue' => $this->series->build(
                    DB::table('subscriptions'),
                    'COALESCE(subscription_date, created_at)',
                    ['COALESCE(SUM(amount_paid), 0)', 'COUNT(*)'],
                    ['revenue', 'subscriptions'],
                    true,
                ),
            ],
            'recentArtists' => User::query()->where('type', 'artist')->latest('id')->limit(5)->get()
                ->map(fn (User $a): array => [
                    'id' => (int) $a->id,
                    'name' => (string) $a->name,
                    'email' => (string) $a->email,
                    'avatarUrl' => SpaSession::avatarUrl($a),
                    'isActive' => (string) $a->status === '1' && (int) $a->account_hold !== 1,
                    'createdAt' => $this->clock->stamp($a->created_at),
                ])->all(),
        ];
    }
}
