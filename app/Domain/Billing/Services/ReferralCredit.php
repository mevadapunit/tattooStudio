<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Models\Referral;

/** Referral credit an artist can spend on the next plan charge (Referral status "Credit"). */
final class ReferralCredit
{
    public function available(int $userId): float
    {
        return round((float) (Referral::query()->where('artist_id', $userId)->where('status', 'Credit')->where('credit', '>', 0)->value('credit') ?? 0), 2);
    }

    /** @return array{credit: float, net: float} */
    public function preview(int $userId, float $price): array
    {
        $credit = min($this->available($userId), $price);

        return ['credit' => round($credit, 2), 'net' => round($price - $credit, 2)];
    }
}
