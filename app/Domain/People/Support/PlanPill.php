<?php

declare(strict_types=1);

namespace App\Domain\People\Support;

use App\Models\Subscription;

/** Plan pill for a subscription row: { label, tone }, plus the artist report's tier name. */
final class PlanPill
{
    /** @return array{label: string, tone: string} */
    public static function of(?Subscription $s): array
    {
        if (! $s || (int) $s->is_plan_active !== 1) {
            return ['label' => 'No plan', 'tone' => 'neutral'];
        }

        return self::named($s);
    }

    /** Badge for any row (history included), ignoring whether it is the active one. @return array{label: string, tone: string} */
    public static function named(Subscription $s): array
    {
        if ($s->tier_state === 'tier_t') {
            return ['label' => 'Trial', 'tone' => 'info'];
        }
        if ($s->tier_state === 'tier_l') {
            return ['label' => 'Limited Access', 'tone' => 'warning'];
        }

        $name = ucfirst((string) $s->plan_name) ?: 'Plan';

        return ['label' => $name, 'tone' => match ($name) {
            'Starter' => 'info',
            'Premium' => 'success',
            'Elite' => 'accent',
            default => 'neutral',
        }];
    }

    public static function tier(?Subscription $s): string
    {
        if (! $s || (int) $s->is_plan_active !== 1) {
            return 'No plan';
        }

        return match ($s->tier_state) {
            'tier_l' => 'Limited Access',
            'tier_t' => 'Trial Expired',
            default => (string) ($s->plan_name ?: 'Plan'),
        };
    }
}
