<?php

declare(strict_types=1);

namespace App\Domain\People\Support;

/** US phone display: "(555) 123-4567" for 10 digits, the raw value otherwise. */
final class Phone
{
    public static function format(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            $digits = substr($digits, 1);
        }

        return strlen($digits) === 10
            ? sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6))
            : trim((string) $phone);
    }

    public static function digits(?string $phone): string
    {
        return preg_replace('/\D/', '', (string) $phone) ?? '';
    }
}
