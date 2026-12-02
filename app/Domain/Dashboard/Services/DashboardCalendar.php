<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Services;

use App\Domain\Dashboard\Support\ShopClock;
use App\Domain\Spa\Enums\PanelRole;
use App\Domain\Spa\Queries\ArtistScope;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard calendar: appointments between two days (inclusive), scoped like the dashboard;
 * for an artist also their weekly business hours, so "+" is only offered on open days.
 */
final class DashboardCalendar
{
    private const DAYS = [
        'sunday' => 'sunday', 'monday' => 'monday', 'tuesday' => 'tuesday', 'wednesday' => 'wednesday',
        'thursday' => 'thrusday', 'friday' => 'friday', 'saturday' => 'saterday',
    ];

    public function __construct(private readonly ArtistScope $scope, private readonly ShopClock $clock) {}

    /** @return array{appointments: list<array<string, mixed>>, hours: array<string, array{from: string, to: string}|null>|null} */
    public function between(User $user, PanelRole $role, CarbonImmutable $from, CarbonImmutable $to, ?int $artistId = null): array
    {
        $q = DB::table('appointments as a')
            ->leftJoin('users as c', 'c.id', '=', 'a.user_id')
            ->leftJoin('users as ar', 'ar.id', '=', 'a.artist_id')
            ->where('a.isarchive', 0)
            ->whereBetween('a.start_datetime', [$from->startOfDay(), $to->endOfDay()]);

        if ($role === PanelRole::Customer) {
            $q->where('a.user_id', $user->id);
        } else {
            $ids = $this->scope->ids($user, $role, $artistId);
            if ($ids !== null) {
                $q->whereIn('a.artist_id', $ids->all() ?: [0]);
            }
        }

        $rows = $q->orderBy('a.start_datetime')->limit(1000)
            ->get(['a.id', 'a.appointment_identifier', 'a.design_name', 'a.start_datetime', 'a.end_datetime', 'a.appointment_status', 'c.name as customer', 'ar.name as artist']);

        return [
            'appointments' => $rows->map(fn (object $a): array => [
                'id' => (int) $a->id,
                'identifier' => (string) $a->appointment_identifier,
                'title' => $a->design_name ?: 'Tattoo session',
                'startAt' => $this->clock->stamp($a->start_datetime),
                'endAt' => $this->clock->stamp($a->end_datetime),
                // Stored as shop wall time already: the calendar shows the same day and time to everyone.
                'localStart' => $a->start_datetime ? substr($this->clock->stamp($a->start_datetime) ?? '', 0, 16) : null,
                'localEnd' => $a->end_datetime ? substr($this->clock->stamp($a->end_datetime) ?? '', 0, 16) : null,
                'status' => $a->appointment_status,
                'customerName' => $a->customer,
                'artistName' => $a->artist,
            ])->all(),
            'hours' => $role === PanelRole::Artist ? $this->hours((int) $user->id) : null,
        ];
    }

    /** Weekly hours: { monday: { from: "09:00", to: "17:00" }, sunday: null, … } (closed = null). */
    private function hours(int $artistId): ?array
    {
        $row = DB::table('time_tables')->where('user_id', $artistId)->first();
        if ($row === null) {
            return null;
        }
        $out = [];
        foreach (self::DAYS as $day => $column) {
            $from = (string) ($row->{"{$column}_from"} ?? '');
            $to = (string) ($row->{"{$column}_to"} ?? '');
            $out[$day] = $from !== '' && $to !== '' && $from !== $to ? ['from' => substr($from, 0, 5), 'to' => substr($to, 0, 5)] : null;
        }

        return $out;
    }
}
