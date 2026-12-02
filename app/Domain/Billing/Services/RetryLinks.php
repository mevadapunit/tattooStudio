<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Support\BillingRules;
use App\Models\SubscriptionFailureLog;
use Illuminate\Support\Str;

/** Retry-payment links for failed ACH payments: one live 48-hour token per failure. */
final class RetryLinks
{
    public const HOURS = 48;

    public const MAX_ATTEMPTS = 3;

    public function url(string $token): string
    {
        return url('/subscription/retry-payment/'.$token);
    }

    /** A fresh token replaces earlier ones; the 48-hour window restarts. */
    public function issue(SubscriptionFailureLog $log): string
    {
        $token = Str::random(64);
        $log->update([
            'retry_token' => $token,
            'retry_payment_link' => $this->url($token),
            'next_retry_at' => now(BillingRules::TZ)->addHours(self::HOURS),
        ]);

        return $token;
    }

    public function isClosed(SubscriptionFailureLog $log): bool
    {
        return in_array($log->status, ['Resolved', 'Stopped', 'Retried'], true) || (int) $log->attempt_number >= self::MAX_ATTEMPTS;
    }
}
