<?php

declare(strict_types=1);

namespace App\Domain\Spa\Enums;

/** The SPA's roles (App\Spa\SpaSession maps the Laravel guards onto them). */
enum PanelRole: string
{
    case Admin = 'ADMIN';
    case Sales = 'SALES';
    case Artist = 'ARTIST';
    case Customer = 'CUSTOMER';

    /** Panel root path: /admin, /studio or /account. */
    public function root(): string
    {
        return match ($this) {
            self::Admin => '/admin',
            self::Sales, self::Artist => '/studio',
            self::Customer => '/account',
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::Customer;
    }
}
