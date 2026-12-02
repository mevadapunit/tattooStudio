<?php

declare(strict_types=1);

namespace App\Domain\Billing\DTOs;

use Closure;

/** One column of a table export: header, value per row, money formatting and an optional total. */
final readonly class ExportColumn
{
    /** @param Closure(mixed): (string|int|float|null) $value */
    public function __construct(
        public string $key,
        public string $header,
        public Closure $value,
        public bool $money = false,
        public bool $total = false,
        public int $width = 14,
    ) {}
}
