<?php

declare(strict_types=1);

namespace App\Domain\People\Enums;

/** Admin › Customers tabs. */
enum CustomerListType: string
{
    case All = 'all';
    case WalkIn = 'walkin';
    case Registered = 'registered';

    public function subtitle(): string
    {
        return match ($this) {
            self::All => 'All customers',
            self::WalkIn => 'Walk-ins',
            self::Registered => 'Registered customers',
        };
    }
}
