<?php

declare(strict_types=1);

namespace App\Domain\Customer\Services;

use App\Domain\Customer\Enums\AppointmentStatus;
use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Domain\Customer\Support\ShopTime;
use App\Models\Appointment;
use App\Models\TimeTable;
use App\Models\TravelDestination;
use Carbon\CarbonImmutable;

/**
 * Bookable start times (reference `availableSlots`): hourly from opening time, the whole session ends
 * by closing time, no overlap with the artist's live appointments, nothing in the past. The
 * appointment being rescheduled is left out of the busy list and its own slot is flagged `current`.
 */
final class SlotFinder
{
    /** Timetable columns keep the legacy spelling. */
    private const DAY_COLUMNS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thrusday', 'friday', 'saterday'];

    /** @return array{from: int, to: int}|null minutes since midnight, null when closed */
    public function workingHours(int $artistId, string $day): ?array
    {
        $tt = TimeTable::where('user_id', $artistId)->first();
        if ($tt === null) {
            return null;
        }
        $col = self::DAY_COLUMNS[(int) CarbonImmutable::parse($day, ShopTime::TZ)->dayOfWeek];
        $from = ShopTime::toMinutes($tt->{"{$col}_from"});
        $to = ShopTime::toMinutes($tt->{"{$col}_to"});

        return $from === null || $to === null || $to <= $from ? null : ['from' => $from, 'to' => $to];
    }

    /** @return array{slots: list<array<string, mixed>>, closed: bool} */
    public function available(int $artistId, string $day, float $hours, ?Appointment $current = null): array
    {
        if ($day < ShopTime::today()) {
            return ['slots' => [], 'closed' => false];
        }
        $wh = $this->workingHours($artistId, $day);
        if ($wh === null) {
            return ['slots' => [], 'closed' => true];
        }

        $dayStart = ShopTime::at($day, '00:00');
        $busy = Appointment::query()
            ->where('artist_id', $artistId)
            ->where('start_datetime', '<', $dayStart->addDay()->format('Y-m-d H:i:s'))
            ->where(fn ($q) => $q->where('end_datetime', '>', $dayStart->format('Y-m-d H:i:s'))
                ->orWhere(fn ($w) => $w->whereNull('end_datetime')->where('start_datetime', '>=', $dayStart->subHours(12)->format('Y-m-d H:i:s'))))
            ->where(fn ($q) => $q->whereNull('appointment_status')->orWhereNotIn('appointment_status', AppointmentStatus::DEAD))
            ->when($current, fn ($q) => $q->where('id', '!=', $current->id))
            ->get(['start_datetime', 'end_datetime'])
            ->map(function (Appointment $a): array {
                $s = ShopTime::parse($a->start_datetime);
                $e = ShopTime::parse($a->end_datetime) ?? $s->addHour();

                return [$s->getTimestamp(), $e->getTimestamp()];
            });

        $duration = (int) round($hours * 60);
        $now = ShopTime::now()->getTimestamp();
        $currentStart = $current ? ShopTime::parse($current->start_datetime) : null;
        $currentHHmm = $currentStart && $currentStart->format('Y-m-d') === $day ? $currentStart->format('H:i') : null;

        $slots = [];
        for ($m = $wh['from']; $m + $duration <= $wh['to']; $m += 60) {
            $time = ShopTime::fromMinutes($m);
            $start = ShopTime::at($day, $time)->getTimestamp();
            $end = $start + $duration * 60;
            if ($start <= $now || $busy->contains(fn (array $r): bool => $start < $r[1] && $end > $r[0])) {
                continue;
            }
            $endTime = ShopTime::fromMinutes($m + $duration);
            $slots[] = ['time' => $time, 'label' => ShopTime::hhmmLabel($time), 'endTime' => $endTime, 'endLabel' => ShopTime::hhmmLabel($endTime)]
                + ($time === $currentHHmm ? ['current' => true] : []);
        }

        return ['slots' => $slots, 'closed' => false];
    }

    /** Travel destination covering that day (any visibility, legacy rule). */
    public function travelOn(int $artistId, string $day): ?TravelDestination
    {
        return TravelDestination::where('artist_id', $artistId)
            ->whereDate('start_date', '<=', $day)
            ->whereDate('end_date', '>=', $day)
            ->orderBy('start_date')
            ->first();
    }

    /** @return array<string, mixed> */
    public function travelJson(TravelDestination $t): array
    {
        return [
            'id' => $t->id,
            'destinationName' => $t->destination_name,
            'address' => $t->address,
            'addressLine2' => $t->address_line_2,
            'city' => $t->city,
            'state' => $t->state,
            'country' => $t->country,
            'zipCode' => $t->zip_code,
            'startDate' => ShopTime::day($t->start_date),
            'endDate' => ShopTime::day($t->end_date),
        ];
    }

    /** Appointment has no travel column: the confirmed location is kept in `message` with this prefix. */
    public const TRAVEL_PREFIX = 'Travel location: ';

    public function travelLine(TravelDestination $t): string
    {
        return self::TRAVEL_PREFIX.implode(', ', array_filter([
            $t->destination_name, $t->address, $t->address_line_2, $t->city, trim("{$t->state} {$t->zip_code}"), $t->country,
        ]));
    }

    public static function travelFromMessage(?string $message): ?string
    {
        return $message !== null && str_starts_with($message, self::TRAVEL_PREFIX) ? substr($message, strlen(self::TRAVEL_PREFIX)) : null;
    }

    /** Day payload for the slot picker. @return array<string, mixed> */
    public function day(int $artistId, string $day, float $hours, ?Appointment $current = null): array
    {
        $result = $this->available($artistId, $day, $hours, $current);
        $travel = $this->travelOn($artistId, $day);
        $wh = $this->workingHours($artistId, $day);

        return [
            'date' => $day,
            'hours' => $hours,
            'slots' => $result['slots'],
            'closed' => $result['closed'],
            'past' => $day < ShopTime::today(),
            'travel' => $travel ? $this->travelJson($travel) : null,
            'workingHours' => $wh ? ['from' => ShopTime::fromMinutes($wh['from']), 'to' => ShopTime::fromMinutes($wh['to'])] : null,
        ];
    }

    /**
     * Server-side slot check: artist works that day, the slot is a real free slot of the right length,
     * and the travel notice was accepted when the artist is away.
     */
    public function assertBookable(int $artistId, string $day, string $time, float $hours, bool $travelConfirmed, ?Appointment $current = null): ?TravelDestination
    {
        $result = $this->available($artistId, $day, $hours, $current);
        if ($result['closed']) {
            throw CustomerRuleViolation::badRequest("The artist doesn't work on that day. Please pick another date.", ['date' => 'The artist is closed on this day.']);
        }
        if (! collect($result['slots'])->contains(fn (array $s): bool => $s['time'] === $time)) {
            throw CustomerRuleViolation::conflict('That time is no longer available. Please pick another slot.', ['time' => 'This slot was just taken or is outside working hours.']);
        }
        $travel = $this->travelOn($artistId, $day);
        if ($travel && ! $travelConfirmed) {
            throw CustomerRuleViolation::conflict(
                "The artist is travelling on that date ({$travel->destination_name}, {$travel->city}). Please confirm you want to book at the travel location.",
                ['travelConfirmed' => 'Confirm the travel location to continue.'],
            );
        }

        return $travel;
    }
}
