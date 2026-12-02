<?php

declare(strict_types=1);

namespace App\Domain\Money\Enums;

enum PaymentStatus: string
{
    case Paid = 'PAID';
    case Partial = 'PARTIAL';
    case Unpaid = 'UNPAID';

    public static function of(float $paid, float $due): self
    {
        return $due <= 0 ? self::Paid : ($paid > 0 ? self::Partial : self::Unpaid);
    }
}
