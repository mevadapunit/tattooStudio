<?php

declare(strict_types=1);

namespace App\Domain\Billing\Enums;

/** subscription_admin_logs.action_type */
enum AdminActionType: string
{
    case Upgrade = 'upgrade';
    case Downgrade = 'downgrade';
    case ManualAssign = 'manual_assign';
    case FreePlan = 'free_plan';

    /** Upgrade / downgrade by price; the first paid plan or an equal price is a manual assignment. */
    public static function forPriceChange(float $oldPrice, float $newPrice): self
    {
        return match (true) {
            $oldPrice <= 0 => self::ManualAssign,
            $newPrice > $oldPrice => self::Upgrade,
            $newPrice < $oldPrice => self::Downgrade,
            default => self::ManualAssign,
        };
    }
}
