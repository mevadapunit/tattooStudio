<?php

declare(strict_types=1);

namespace App\Domain\People\DTOs;

use App\Domain\People\Enums\ReferralStatus;

/** Referral list filters: search, effective status, referred-on range, referring artist (admin). */
final readonly class ReferralFilters
{
    public function __construct(
        public ?string $q = null,
        public ?ReferralStatus $status = null,
        public ?string $from = null,
        public ?string $to = null,
        public ?int $artistId = null,
    ) {}
}
