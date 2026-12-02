<?php

declare(strict_types=1);

namespace App\Domain\Bookings\DTOs;

/** Filters of the reviews list and its summary tiles. */
final readonly class ReviewFilters
{
    /** @param list<int> $artistIds */
    public function __construct(
        public string $status = 'all',
        public ?string $from = null,
        public ?string $to = null,
        public array $artistIds = [],
        public ?int $reviewId = null,
        public string $search = '',
    ) {}
}
