<?php

declare(strict_types=1);

namespace App\Domain\Bookings\DTOs;

/** What a consent link token proves: which quote, and until when. */
final readonly class ConsentClaims
{
    public function __construct(public int $quoteId, public int $expiresAt) {}
}
