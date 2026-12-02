<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Enums;

/** Outcome of asking a customer for a review. */
enum ReviewRequestResult: string
{
    case Sent = 'sent';
    case NoEmail = 'no_email';
    case Exists = 'exists';
    case Skipped = 'skipped';

    /** Sentence for the "done" toast, or null when there is nothing to say. */
    public function message(?string $customerName): ?string
    {
        $who = trim((string) $customerName) ?: 'The customer';

        return match ($this) {
            self::Sent => "{$who} was emailed a link to review the tattoo.",
            self::NoEmail => 'No review email: '.($who === 'The customer' ? 'this customer has' : "{$who} has").' no email address.',
            default => null,
        };
    }
}
