<?php

declare(strict_types=1);

namespace App\Domain\Money\Support;

/** Rounding and number parsing shared by every money calculation. */
final class Money
{
    public static function round(float $n): float
    {
        return round($n + PHP_FLOAT_EPSILON, 2);
    }

    public static function num(mixed $v): float
    {
        return $v === null || $v === '' || ! is_numeric($v) ? 0.0 : (float) $v;
    }

    public static function format(float $n): string
    {
        return '$'.number_format($n, 2);
    }
}
