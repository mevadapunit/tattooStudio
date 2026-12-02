<?php

declare(strict_types=1);

namespace App\Domain\Money\DTOs;

use App\Domain\Money\Enums\CcFeeMode;

/** The artist's split and card fee settings: everything the money maths needs. */
final readonly class FeeSettings
{
    public function __construct(
        public float $shopPercentage,
        public ?CcFeeMode $ccFees,
        public float $ccFeesPercentage,
    ) {}

    /** Used when a row has no artist (legacy data). */
    public static function fallback(): self
    {
        return new self(40.0, null, 0.0);
    }
}
