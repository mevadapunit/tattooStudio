<?php

declare(strict_types=1);

namespace App\Domain\Money\Support;

use Carbon\CarbonImmutable;

/** Money dates use the shop's timezone (legacy: America/Los_Angeles). */
final class ShopClock
{
    public const TZ = 'America/Los_Angeles';

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TZ);
    }

    public function today(): string
    {
        return $this->now()->toDateString();
    }

    /** "YYYY-MM-DD HH:mm:ss", the deposit_log date format. */
    public function stamp(): string
    {
        return $this->now()->format('Y-m-d H:i:s');
    }
}
