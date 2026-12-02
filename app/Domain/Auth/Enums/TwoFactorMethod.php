<?php

declare(strict_types=1);

namespace App\Domain\Auth\Enums;

enum TwoFactorMethod: string
{
    case App = 'app';
    case Email = 'email';
}
