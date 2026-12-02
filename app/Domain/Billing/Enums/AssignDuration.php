<?php

declare(strict_types=1);

namespace App\Domain\Billing\Enums;

/** How long a manually assigned plan lasts (request value => stored duration_type). */
enum AssignDuration: string
{
    case Auto = 'auto';
    case Date = 'date';
    case Years = 'years';

    /** Value written to subscription_admin_logs.duration_type (the Blade values). */
    public function stored(): string
    {
        return match ($this) {
            self::Auto => 'auto',
            self::Date => 'manual',
            self::Years => 'manual_year',
        };
    }
}
