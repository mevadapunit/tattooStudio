<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\AuthPolicy;
use App\Domain\Auth\DTOs\LoginChallenge;
use App\Models\User;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Str;

/** The open second sign-in step: 5 minutes, 5 wrong codes, one session per challenge. */
final class LoginChallenges
{
    public function __construct(private readonly Cache $cache) {}

    public function create(User $user, bool $remember): string
    {
        $token = Str::random(48);
        $this->cache->put($this->key($token), ['userId' => $user->id, 'remember' => $remember, 'attempts' => 0], AuthPolicy::CHALLENGE_TTL);

        return $token;
    }

    public function find(string $token): ?LoginChallenge
    {
        $rec = $this->cache->get($this->key($token));

        return is_array($rec) ? new LoginChallenge($token, (int) $rec['userId'], (bool) $rec['remember'], (int) $rec['attempts']) : null;
    }

    /** Count a wrong code; returns attempts used. */
    public function bump(LoginChallenge $challenge): int
    {
        $attempts = $challenge->attempts + 1;
        $this->cache->put($this->key($challenge->token), ['userId' => $challenge->userId, 'remember' => $challenge->remember, 'attempts' => $attempts], AuthPolicy::CHALLENGE_TTL);

        return $attempts;
    }

    /** True only for the request that removes it. */
    public function consume(string $token): bool
    {
        return $this->cache->pull($this->key($token)) !== null;
    }

    private function key(string $token): string
    {
        return 'tm:2fa:login:'.hash('sha256', $token);
    }
}
