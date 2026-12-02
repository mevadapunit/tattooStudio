<?php

declare(strict_types=1);

namespace App\Domain\Customer\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Shop time: every appointment column holds America/Los_Angeles wall-clock time (legacy rule), so
 * parsing and labels all happen in that zone. Pure functions, no state.
 */
final class ShopTime
{
    public const TZ = 'America/Los_Angeles';

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TZ);
    }

    public static function today(): string
    {
        return self::now()->format('Y-m-d');
    }

    public static function parse(DateTimeInterface|string|null $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::parse($value->format('Y-m-d H:i:s'), self::TZ);
        }
        try {
            return CarbonImmutable::parse($value, self::TZ);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function at(string $day, string $hhmm): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', "{$day} {$hhmm}", self::TZ);
    }

    /** "2026-03-04T14:30:00" (wall clock, no offset: the SPA reads it as shop time). */
    public static function stamp(DateTimeInterface|string|null $value): ?string
    {
        return self::parse($value)?->format('Y-m-d\TH:i:s');
    }

    public static function day(DateTimeInterface|string|null $value): ?string
    {
        return self::parse($value)?->format('Y-m-d');
    }

    /** "Mar 4, 2026". */
    public static function dateLabel(DateTimeInterface|string|null $value): ?string
    {
        return self::parse($value)?->format('M j, Y');
    }

    /** "Wed, Mar 4, 2026". */
    public static function longDate(DateTimeInterface|string|null $value): ?string
    {
        return self::parse($value)?->format('D, M j, Y');
    }

    /** "2:30 PM". */
    public static function timeLabel(DateTimeInterface|string|null $value): ?string
    {
        return self::parse($value)?->format('g:i A');
    }

    /** "2:30 PM – 4:30 PM". */
    public static function range(DateTimeInterface|string|null $start, DateTimeInterface|string|null $end): ?string
    {
        $from = self::timeLabel($start);
        if ($from === null) {
            return null;
        }
        $to = self::timeLabel($end);

        return $to ? "{$from} – {$to}" : $from;
    }

    public static function isFuture(DateTimeInterface|string|null $value): bool
    {
        $at = self::parse($value);

        return $at === null || $at->greaterThan(self::now());
    }

    /** "14:30" → "2:30 PM". */
    public static function hhmmLabel(string $hhmm): string
    {
        return CarbonImmutable::createFromFormat('H:i', $hhmm, self::TZ)->format('g:i A');
    }

    public static function toMinutes(?string $hhmm): ?int
    {
        return $hhmm !== null && preg_match('/^(\d{1,2}):(\d{2})/', $hhmm, $m) ? (int) $m[1] * 60 + (int) $m[2] : null;
    }

    public static function fromMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
