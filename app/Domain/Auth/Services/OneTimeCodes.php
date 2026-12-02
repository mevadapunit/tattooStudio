<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\AuthPolicy;
use App\Domain\Auth\DTOs\IssuedCode;
use App\Domain\Auth\Exceptions\AuthFailure;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Emailed 6-digit codes keyed by purpose + subject (an email address, or "user:<id>" for two-step):
 * 10 minutes, one use, 5 wrong tries burn it, one send a minute and 5 an hour. Only a hash is kept.
 */
final class OneTimeCodes
{
    public function __construct(private readonly Cache $cache, private readonly AttemptLimiter $limiter) {}

    public function issue(string $purpose, string $subject, string $cooldownMessage = 'Please wait before requesting another code.', string $hourlyMessage = 'Too many codes requested. Try again later.'): IssuedCode
    {
        $id = $this->id($purpose, $subject);
        $this->limiter->cooldown("otp:{$id}", AuthPolicy::OTP_RESEND, $cooldownMessage);
        $this->limiter->hit("otp:hour:{$id}", AuthPolicy::OTP_PER_HOUR, 3600, $hourlyMessage);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->cache->put("tm:otp:{$id}", ['hash' => hash('sha256', $code), 'attempts' => 0], AuthPolicy::OTP_TTL);

        return new IssuedCode($code, AuthPolicy::OTP_RESEND);
    }

    public function resendIn(string $purpose, string $subject): int
    {
        return $this->limiter->cooldownLeft('otp:'.$this->id($purpose, $subject));
    }

    /** Check and use up a code; throws OTP_EXPIRED / OTP_INVALID with attempts left. */
    public function consume(string $purpose, string $subject, string $code): void
    {
        $key = 'tm:otp:'.$this->id($purpose, $subject);
        $rec = $this->cache->get($key);
        if (! is_array($rec)) {
            throw AuthFailure::expired('This code has expired. Request a new one.');
        }
        if (hash_equals($rec['hash'], hash('sha256', trim($code)))) {
            $this->cache->forget($key);

            return;
        }
        $rec['attempts']++;
        $left = AuthPolicy::OTP_VERIFY_ATTEMPTS - $rec['attempts'];
        if ($left <= 0) {
            $this->cache->forget($key);
            throw AuthFailure::expired('Too many incorrect attempts. Request a new code.');
        }
        $this->cache->put($key, $rec, AuthPolicy::OTP_TTL);
        throw AuthFailure::wrongCode("Incorrect code. {$left} attempt".($left === 1 ? '' : 's').' left.');
    }

    /** Like consume(), but answers true/false (two-step codes, where a miss may be another kind of code). */
    public function check(string $purpose, string $subject, string $code): bool
    {
        try {
            $this->consume($purpose, $subject, $code);

            return true;
        } catch (AuthFailure) {
            return false;
        }
    }

    private function id(string $purpose, string $subject): string
    {
        return $purpose.':'.strtolower(trim($subject));
    }
}
