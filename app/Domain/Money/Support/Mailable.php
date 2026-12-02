<?php

declare(strict_types=1);

namespace App\Domain\Money\Support;

/** Whether an address can receive mail (walk-ins without an email get a placeholder). */
final class Mailable
{
    public const NO_EMAIL_DOMAIN = 'walk-in.invalid';

    public static function ok(?string $email): bool
    {
        return $email !== null && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && ! str_ends_with($email, '@'.self::NO_EMAIL_DOMAIN) && ! str_starts_with($email, 'deleted+');
    }

    public static function display(?string $email): ?string
    {
        return $email && ! str_ends_with($email, '@'.self::NO_EMAIL_DOMAIN) ? $email : null;
    }
}
