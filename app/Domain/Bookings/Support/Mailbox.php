<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Support;

/** Whether an address can receive mail (walk-in placeholders end in `.invalid`). */
final class Mailbox
{
    public static function deliverable(?string $email): bool
    {
        $email = trim((string) $email);

        return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false && ! str_ends_with(strtolower($email), '.invalid');
    }
}
