<?php

declare(strict_types=1);

namespace App\Domain\Auth\Support;

/** "jo•••@gmail.com": enough for the owner to recognise, not the whole address. */
final class EmailMask
{
    public static function mask(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, min(2, max(1, mb_strlen($local) - 1))).'•••@'.$domain;
    }
}
