<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\AuthPolicy;
use App\Domain\Auth\DTOs\LoginChallenge;
use App\Domain\Auth\DTOs\SecondFactorResult;
use App\Domain\Auth\Exceptions\AuthFailure;
use App\Domain\Auth\Services\LoginAttemptLimiter;
use App\Domain\Auth\Services\LoginChallenges;
use App\Domain\Auth\Services\SessionAuthenticator;
use App\Domain\Auth\Services\TrustedDevices;
use App\Domain\Auth\Services\TwoFactorService;
use App\Models\User;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;

/** Second sign-in step: an authenticator, emailed or backup code finishes the sign-in. */
final class CompleteTwoStepLogin
{
    public function __construct(
        private readonly LoginChallenges $challenges,
        private readonly LoginAttemptLimiter $limiter,
        private readonly TwoFactorService $twoFactor,
        private readonly TrustedDevices $trusted,
        private readonly SessionAuthenticator $sessions,
        private readonly LoggerInterface $log,
    ) {}

    public function handle(Request $request, string $token, string $code): SecondFactorResult
    {
        $ip = (string) $request->ip();
        $this->limiter->assertIpAllowed($ip);

        $challenge = $this->challenges->find($token) ?? throw $this->expired();
        $user = User::query()->find($challenge->userId);
        if (! $user) {
            $this->challenges->consume($token);
            throw AuthFailure::of(403, 'ACCOUNT_BLOCKED', "This account can't sign in right now. Please contact support.");
        }
        if ($this->limiter->lockedFor($user) > 0) {
            $this->challenges->consume($token);
            $this->limiter->assertNotLocked($user);
        }

        // Turned off in the meantime: the password was already checked, so the sign-in continues.
        $ok = $user->two_factor_enabled_at ? $this->twoFactor->verify($user, $code) : new SecondFactorResult('totp');
        if (! $ok) {
            $this->wrong($ip, $user, $challenge);
        }

        if (! $this->challenges->consume($token)) {
            throw $this->expired();
        }
        $this->limiter->clear($user);
        $this->sessions->signIn($request, $user, $challenge->remember);
        if ($challenge->remember && $user->two_factor_enabled_at) {
            $this->trusted->trust($request, $user->id);
        }
        if ($ok->method === 'backup') {
            $this->log->info("Two-step backup code used by user #{$user->id}; {$ok->backupCodesLeft} left");
        }

        return $ok;
    }

    private function wrong(string $ip, User $user, LoginChallenge $challenge): never
    {
        $this->limiter->recordIpFailure($ip);
        // Wrong codes count towards the same lockout as wrong passwords.
        $accountLeft = $this->limiter->recordAccountFailure($user);
        $attempts = $this->challenges->bump($challenge);
        if ($accountLeft === 0) {
            $this->challenges->consume($challenge->token);
            throw AuthFailure::locked(AuthPolicy::LOCK_SECONDS);
        }
        $left = AuthPolicy::CHALLENGE_ATTEMPTS - $attempts;
        if ($left <= 0) {
            $this->challenges->consume($challenge->token);
            throw AuthFailure::of(422, 'OTP_EXPIRED', 'Too many incorrect codes. Please sign in again.');
        }
        throw AuthFailure::wrongCode("Incorrect code. {$left} attempt".($left === 1 ? '' : 's').' left.');
    }

    private function expired(): AuthFailure
    {
        return AuthFailure::of(422, 'OTP_EXPIRED', 'This sign-in step has expired. Please sign in again.');
    }
}
