<?php

declare(strict_types=1);

namespace App\Domain\People\DTOs;

/** Artist report filters: search, sales rep ("admin" or a user id), tier (plan name, "Limited Access", "none"), sign-up range. */
final readonly class ArtistReportFilters
{
    public function __construct(
        public ?string $q = null,
        public ?string $salesRep = null,
        public ?string $tier = null,
        public ?string $from = null,
        public ?string $to = null,
    ) {}
}
