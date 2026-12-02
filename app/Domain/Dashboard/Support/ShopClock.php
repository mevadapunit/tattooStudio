<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Support;

use Carbon\CarbonImmutable;

/** The shop's wall clock (America/Los_Angeles): dates in the database are stored that way. */
final class ShopClock
{
    public const TZ = 'America/Los_Angeles';

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TZ);
    }

    /** "2026-11-30T14:00:00" (no offset), as every SPA date. */
    public function stamp(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }
        try {
            return CarbonImmutable::parse((string) $value, self::TZ)->format('Y-m-d\TH:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    /** The last $n calendar months, oldest first, as "yyyy-mm". @return list<string> */
    public function lastMonths(int $n = 6): array
    {
        $start = $this->now()->startOfMonth()->subMonths($n - 1);

        return array_map(fn (int $i): string => $start->addMonths($i)->format('Y-m'), range(0, $n - 1));
    }

    public function sixMonthsAgo(): CarbonImmutable
    {
        return $this->now()->startOfMonth()->subMonths(5);
    }
}
