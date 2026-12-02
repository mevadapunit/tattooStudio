<?php

declare(strict_types=1);

namespace App\Domain\Auth\Enums;

/** The panel chosen on /sign-in (?role=…). Studio is the artist's front desk. */
enum LoginRole: string
{
    case Admin = 'admin';
    case Sales = 'sales';
    case Artist = 'artist';
    case Studio = 'studio';
    case Customer = 'customer';

    public function accountType(): ?AccountType
    {
        return AccountType::tryFrom($this->value);
    }
}
