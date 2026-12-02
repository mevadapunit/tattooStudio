<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\AuthPolicy;
use App\Domain\Auth\Exceptions\AuthFailure;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Wrong passwords and wrong two-step codes: 5 per account lock it for 15 minutes; 30 failures
 * from one IP in 15 minutes pause that IP. Successes never count.
 */
final class LoginAttemptLimiter
{
    public function __construct(private readonly AttemptLimiter $limiter) {}

    public function assertIpAllowed(string $ip): void
    {
        $this->limiter->assertUnder($this->ipKey($ip), AuthPolicy::MAX_FAILURES_PER_IP, AuthPolicy::IP_MESSAGE);
    }

    public function recordIpFailure(string $ip): void
    {
        $this->limiter->record($this->ipKey($ip), AuthPolicy::IP_WINDOW);
    }

    public function lockedFor(User $user): int
    {
        if (! $user->locked_until) {
            return 0;
        }
        $until = CarbonImmutable::parse($user->locked_until);

        return $until->isFuture() ? (int) max(1, now()->diffInSeconds($until)) : 0;
    }

    public function assertNotLocked(User $user): void
    {
        $left = $this->lockedFor($user);
        if ($left > 0) {
            throw AuthFailure::locked($left);
        }
    }

    /** Count a failure on the account. Returns attempts left (0 = now locked). */
    public function recordAccountFailure(User $user): int
    {
        $failures = (int) $user->failed_login_count + 1;
        $lock = $failures >= AuthPolicy::MAX_FAILURES;
        $user->forceFill([
            'failed_login_count' => $lock ? 0 : $failures,
            'locked_until' => $lock ? now()->addSeconds(AuthPolicy::LOCK_SECONDS) : null,
        ])->saveQuietly();

        return $lock ? 0 : AuthPolicy::MAX_FAILURES - $failures;
    }

    public function clear(User $user): void
    {
        if ((int) $user->failed_login_count !== 0 || $user->locked_until) {
            $user->forceFill(['failed_login_count' => 0, 'locked_until' => null])->saveQuietly();
        }
    }

    private function ipKey(string $ip): string
    {
        return "login:fail:ip:{$ip}";
    }
}
