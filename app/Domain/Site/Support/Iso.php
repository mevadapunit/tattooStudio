<?php

declare(strict_types=1);

namespace App\Domain\Site\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Timestamps as the SPA expects them: UTC ISO-8601 with milliseconds (also the optimistic-lock token). */
final class Iso
{
    public static function from(CarbonInterface|string|null $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $date = $value instanceof CarbonInterface ? Carbon::instance($value) : Carbon::parse($value);

        return $date->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');
    }
}
