<?php

declare(strict_types=1);

namespace App\Domain\Auth\Enums;

/** users.type values that sign in with a password, with their session guard and SPA role. */
enum AccountType: string
{
    case Admin = 'admin';
    case Sales = 'sales';
    case Artist = 'artist';
    case Customer = 'customer';

    public function guard(): string
    {
        return match ($this) {
            self::Admin => 'admins',
            self::Sales => 'sales',
            self::Artist => 'artists',
            self::Customer => 'customers',
        };
    }

    public function role(): string
    {
        return strtoupper($this->value);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
