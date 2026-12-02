<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Services;

use App\Domain\Dashboard\DTOs\Kpi;
use App\Domain\Dashboard\Support\Bookings;
use App\Domain\Dashboard\Support\ShopClock;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * /account home: quote / booking KPIs, plus the extras (confirmed, unpaid balance, deposits due,
 * priced quotes ready to book, upcoming appointments) from tattoome-next customer-dashboard.
 */
final class CustomerDashboard
{
    private const NEEDS_DEPOSIT = ['BOOKED_DEPOSIT_REQUIRED'];

    public function __construct(private readonly ShopClock $clock) {}

    /** @return array<string, mixed> */
    public function build(User $user): array
    {
        $id = (int) $user->id;
        $now = $this->clock->now();
        $quotes = fn (): Builder => DB::table('quotes')->where('user_id', $id)->where('quote_type', 0);
        $upcoming = fn (): Builder => Bookings::live(DB::table('appointments')->where('appointments.user_id', $id)->where('start_datetime', '>=', $now));

        $unpaid = DB::table('payments as p')->join('appointments as a', 'a.id', '=', 'p.appointment_id')
            ->where('p.customer_id', $id)->where('p.total_due', '>', 0)->where('p.isarchive', 0)
            ->where(fn (Builder $w) => $w->whereNull('a.appointment_status')->orWhereNotIn('a.appointment_status', Bookings::DEAD))
            ->get(['p.total_due']);

        $kpis = [
            new Kpi('quotes', 'Quotes requested', $quotes()->count()),
            new Kpi('open', 'Awaiting response', $quotes()->whereIn('status', Bookings::OPEN_QUOTE)->count()),
            new Kpi('upcoming', 'Upcoming appointments', $upcoming()->count()),
        ];

        $next = $upcoming()->leftJoin('users as ar', 'ar.id', '=', 'appointments.artist_id')->orderBy('start_datetime')
            ->get(['appointments.id', 'appointments.appointment_identifier', 'appointments.design_name', 'appointments.start_datetime', 'appointments.end_datetime', 'appointments.appointment_status', 'appointments.total_quote', 'ar.name as artist', 'ar.username as artist_username']);

        $bookable = DB::table('quotes as q')->leftJoin('users as ar', 'ar.id', '=', 'q.artist_id')
            ->where('q.user_id', $id)->where('q.isarchive', 0)->where('q.quote_type', 0)->whereIn('q.status', ['PriceProposed', 'DiscountOffered'])
            ->orderByDesc('q.id')->limit(6)
            ->get(['q.id', 'q.design_name', 'q.status', 'q.created_at', 'q.provide_price', 'q.discounted_price', 'q.deposit_amount', 'ar.id as artist_id', 'ar.name as artist', 'ar.username as artist_username']);

        return [
            'kpis' => array_map(fn (Kpi $k): array => $k->toArray(), $kpis),
            'nextAppointments' => $next->take(3)->map(fn (object $a): array => $this->appointment($a))->values()->all(),
            'extras' => [
                'stats' => [
                    'upcoming' => $next->count(),
                    'confirmed' => DB::table('appointments')->where('user_id', $id)->whereIn('appointment_status', ['CONFIRMED', 'RESCHEDULED'])->where('isarchive', 0)->count(),
                    'pendingQuotes' => $quotes()->whereIn('status', Bookings::OPEN_QUOTE)->where('isarchive', 0)->count(),
                    'unpaidCount' => $unpaid->count(),
                    'unpaidTotal' => round((float) $unpaid->sum('total_due'), 2),
                    'depositDue' => $upcoming()->whereIn('appointment_status', self::NEEDS_DEPOSIT)->count(),
                ],
                'bookable' => $bookable->map(fn (object $q): array => [
                    'id' => (int) $q->id,
                    'designName' => $q->design_name,
                    'status' => $q->status,
                    'createdAt' => $this->clock->stamp($q->created_at),
                    'price' => (float) ($q->discounted_price ?: $q->provide_price),
                    'originalPrice' => $q->discounted_price ? (float) $q->provide_price : null,
                    'deposit' => (float) $q->deposit_amount,
                    'artist' => $q->artist_id ? ['id' => (int) $q->artist_id, 'name' => $q->artist, 'username' => $q->artist_username] : null,
                ])->all(),
                'upcoming' => $next->take(6)->map(fn (object $a): array => $this->appointment($a))->values()->all(),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function appointment(object $a): array
    {
        $start = $this->clock->stamp($a->start_datetime);

        return [
            'id' => (int) $a->id,
            'identifier' => $a->appointment_identifier,
            'designName' => $a->design_name,
            'startAt' => $start,
            'endAt' => $this->clock->stamp($a->end_datetime),
            'date' => $start ? substr($start, 0, 10) : null,
            'status' => $a->appointment_status,
            'totalQuote' => $a->total_quote !== null ? (float) $a->total_quote : null,
            'artist' => $a->artist ? ['name' => $a->artist, 'username' => $a->artist_username] : null,
        ];
    }
}
