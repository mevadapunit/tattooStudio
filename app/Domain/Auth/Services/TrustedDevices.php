<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\AuthPolicy;
use App\Models\Spa\Auth\TrustedDevice;
use Illuminate\Contracts\Cookie\QueueingFactory as CookieJar;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * "Remember me for 30 days": a browser that passed two-step login with the box ticked skips the code
 * for 30 days. A random token in an HttpOnly cookie per account; only its hash is stored.
 */
final class TrustedDevices
{
    public function __construct(private readonly CookieJar $cookies) {}

    public function trust(Request $request, int $userId): void
    {
        $token = Str::random(48);
        TrustedDevice::query()->where('user_id', $userId)->where('expires_at', '<=', now())->delete();
        TrustedDevice::query()->create([
            'user_id' => $userId,
            'token_hash' => hash('sha256', $token),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
            'created_at' => now(),
            'expires_at' => now()->addDays(AuthPolicy::TRUST_DAYS),
        ]);
        $this->cookies->queue($this->cookies->make($this->cookieName($userId), $token, AuthPolicy::TRUST_DAYS * 1440, '/', null, null, true, false, 'lax'));
    }

    public function isTrusted(Request $request, int $userId): bool
    {
        $token = $request->cookie($this->cookieName($userId));

        return is_string($token) && $token !== ''
            && TrustedDevice::query()->where('user_id', $userId)->where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->exists();
    }

    /** Ask every browser for the code again (password or two-step change, sign out everywhere). */
    public function forget(int $userId): void
    {
        TrustedDevice::query()->where('user_id', $userId)->delete();
    }

    private function cookieName(int $userId): string
    {
        return 'tm_td_'.substr(hash('sha256', "trusted:{$userId}"), 0, 16);
    }
}
