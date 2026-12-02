<?php

declare(strict_types=1);

namespace App\Domain\Bookings\DTOs;

/** What is known about one walk-in, for its progress through the walk-in steps. */
final readonly class FunnelFacts
{
    public function __construct(
        public bool $formSigned,
        public bool $hasTattoo,
        public bool $booked,
        public bool $sameDay,
        public bool $paidFull,
        public bool $done,
        public bool $aftercare,
        public bool $canEmail,
        /** Review request status value, or null when none was asked for yet. */
        public ?string $review,
        public bool $converted,
    ) {}
}
