<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Services;

use App\Domain\Dashboard\DTOs\Kpi;
use App\Domain\Dashboard\Queries\MonthlySeries;
use App\Domain\Dashboard\Support\Bookings;
use App\Domain\Dashboard\Support\ShopClock;
use App\Domain\Spa\Enums\PanelRole;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * /studio home for artists, their front desk (Studio Admin) and sales: open quotes, upcoming
 * bookings, this month's money (artist only), bookings / revenue trends, next appointments.
 */
final class StudioDashboard
{
    public function __construct(private readonly ShopClock $clock, private readonly MonthlySeries $series) {}

    /** @return array<string, mixed> */
    public function build(User $user, PanelRole $role, bool $studioAdmin): array
    {
        $now = $this->clock->now();
        $artistIds = $role === PanelRole::Sales
            ? DB::table('users')->where('type', 'artist')->where('created_by', $user->id)->pluck('id')->all()
            : [(int) $user->id];
        $mine = fn (Builder $q, string $col = 'artist_id'): Builder => $q->whereIn($col, $artistIds ?: [0]);
        $upcoming = fn (): Builder => Bookings::live($mine(DB::table('appointments'))->where('isarchive', 0)->where('start_datetime', '>=', $now));

        $kpis = [
            new Kpi('quotes', 'Open quotes', $mine(DB::table('quotes'))->whereIn('status', Bookings::OPEN_QUOTE)->where('isarchive', 0)->count()),
            new Kpi('upcoming', 'Upcoming appointments', $upcoming()->count()),
        ];
        $trend = null;

        if ($role === PanelRole::Artist) {
            if (! $studioAdmin) {
                $month = DB::table('payments')->where('artist_id', $user->id)->where('isarchive', 0)->where('date', '>=', $now->startOfMonth()->toDateString());
                $kpis[] = new Kpi('revenue', 'Revenue this month', round((float) (clone $month)->sum('price'), 2), null, true);
                $kpis[] = new Kpi('tips', 'Tips this month', round((float) (clone $month)->sum('tips'), 2), null, true);
            }
            $kpis[] = new Kpi('customers', 'Customers', $this->customerCount((int) $user->id));
            $kpis[] = new Kpi('appointments', 'All appointments', DB::table('appointments')->where('artist_id', $user->id)->count());
            $kpis[] = new Kpi('artworks', 'Artworks', DB::table('artworks')->where('user_id', $user->id)->count());

            $trend = array_filter([
                'revenue' => $studioAdmin ? null : $this->series->build(
                    DB::table('payments')->where('artist_id', $user->id)->where('isarchive', 0),
                    'date',
                    ['COALESCE(SUM(price), 0)', 'COALESCE(SUM(tips), 0)'],
                    ['revenue', 'tips'],
                    true,
                ),
                'bookings' => $this->series->build(
                    DB::table('appointments')->where('artist_id', $user->id),
                    'start_datetime',
                    ['COUNT(*)', "SUM(appointment_status IN ('".implode("','", Bookings::DEAD)."'))"],
                    ['booked', 'cancelled'],
                ),
            ]);
        }

        if ($role === PanelRole::Sales) {
            array_unshift($kpis, new Kpi('artists', 'My artists', count($artistIds)));
            $trend = ['growth' => $this->series->build(
                DB::table('users')->where('type', 'artist')->where('created_by', $user->id),
                'created_at',
                ['COUNT(*)', '0'],
                ['artists', 'none'],
            )];
        }

        return [
            'kpis' => array_map(fn (Kpi $k): array => $k->toArray(), $kpis),
            'trend' => $trend,
            'subscription' => $role === PanelRole::Artist && ! $studioAdmin ? $this->subscription((int) $user->id) : null,
            'nextAppointments' => $upcoming()
                ->leftJoin('users as c', 'c.id', '=', 'appointments.user_id')
                ->orderBy('start_datetime')->limit(5)
                ->get(['appointments.id', 'appointments.design_name', 'appointments.start_datetime', 'appointments.end_datetime', 'appointments.appointment_status', 'c.name as customer'])
                ->map(fn (object $a): array => [
                    'id' => (int) $a->id,
                    'designName' => $a->design_name,
                    'startAt' => $this->clock->stamp($a->start_datetime),
                    'endAt' => $this->clock->stamp($a->end_datetime),
                    'status' => $a->appointment_status,
                    'customer' => $a->customer ? ['name' => $a->customer] : null,
                ])->all(),
        ];
    }

    /** Customers and walk-ins linked to the artist (bookings, quotes, conversions, created by). */
    private function customerCount(int $artistId): int
    {
        return DB::table('users')->where('type', 'customer')->where(function (Builder $w) use ($artistId): void {
            $w->whereIn('id', fn (Builder $s) => $s->select('user_id')->from('quotes')->where('artist_id', $artistId))
                ->orWhereIn('id', fn (Builder $s) => $s->select('user_id')->from('appointments')->where('artist_id', $artistId))
                ->orWhereIn('id', fn (Builder $s) => $s->select('user_id')->from('customer_conversions')->where('artist_id', $artistId))
                ->orWhere('created_by', $artistId);
        })->count();
    }

    /** @return array{planName: string, status: string|null, expiresAt: string|null}|null */
    private function subscription(int $artistId): ?array
    {
        $sub = DB::table('subscriptions')->where('user_id', $artistId)->where('is_plan_active', 1)->orderByDesc('id')->first();

        return $sub ? [
            'planName' => (string) ($sub->plan_name ?: 'Current'),
            'status' => $sub->status,
            'expiresAt' => $this->clock->stamp($sub->expires_at),
        ] : null;
    }
}
