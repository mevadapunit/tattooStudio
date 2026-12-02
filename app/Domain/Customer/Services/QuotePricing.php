<?php

declare(strict_types=1);

namespace App\Domain\Customer\Services;

use App\Models\Quote;

/** Price, deposit and session length of a quote (reference `effectivePrice` / `quoteDeposit` / `durationHours`). */
final class QuotePricing
{
    /** Discounted price when set and non-zero, else the provided price (0 when not priced). */
    public function price(Quote $quote): float
    {
        $discounted = (float) ($quote->discounted_price ?? 0);

        return $discounted > 0 ? $discounted : (float) ($quote->provide_price ?? 0);
    }

    public function originalPrice(Quote $quote): ?float
    {
        return $quote->provide_price !== null && $quote->provide_price !== '' ? (float) $quote->provide_price : null;
    }

    public function isDiscounted(Quote $quote): bool
    {
        return (float) ($quote->discounted_price ?? 0) > 0;
    }

    /** Deposit is due only when the quote requires one and the amount is positive. */
    public function deposit(?Quote $quote): float
    {
        if ($quote === null || $quote->deposit_required !== 'Yes') {
            return 0.0;
        }
        $amount = (float) ($quote->deposit_amount ?? 0);

        return $amount > 0 ? $amount : 0.0;
    }

    /** "2", "1.5", "2-3" → first number, clamped to 0.5–12 h; 1 h when unknown. */
    public function hours(?string $estimate): float
    {
        $first = explode('-', str_replace(',', '.', (string) $estimate))[0];
        $n = is_numeric(trim($first)) ? (float) trim($first) : 0.0;

        return $n > 0 ? min(max($n, 0.5), 12.0) : 1.0;
    }
}
