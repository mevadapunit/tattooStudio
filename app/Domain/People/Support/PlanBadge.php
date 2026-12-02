<?php

declare(strict_types=1);

namespace App\Domain\People\Support;

use App\Models\Subscription;

/** Plan label and badge tone for an artist's active subscription (same naming as the artist pages). */
final class PlanBadge
{
    /** @return array{label: string, tone: string} */
    public function forArtist(int $artistId): array
    {
        $s = Subscription::query()->where('user_id', $artistId)->where('is_plan_active', 1)->latest('id')->first();
        if ($s === null) {
            return ['label' => 'No plan', 'tone' => 'neutral'];
        }
        if ($s->tier_state === 'tier_t') {
            return ['label' => 'Trial', 'tone' => 'accent'];
        }
        if ($s->tier_state === 'tier_l') {
            return ['label' => 'Limited Access', 'tone' => 'warning'];
        }

        return match (strtolower((string) $s->plan_name)) {
            'starter' => ['label' => 'Starter', 'tone' => 'info'],
            'premium' => ['label' => 'Premium', 'tone' => 'success'],
            'elite' => ['label' => 'Elite', 'tone' => 'accent'],
            'limited' => ['label' => 'Limited', 'tone' => 'warning'],
            default => ['label' => ucfirst((string) $s->plan_name) ?: 'Plan', 'tone' => 'neutral'],
        };
    }
}
