<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Exceptions\AuthFailure;
use Illuminate\Contracts\Cache\Repository as Cache;

/** Fixed-window counters and cooldowns in the cache (sign-in failures, code sends, test emails). */
final class AttemptLimiter
{
    public function __construct(private readonly Cache $cache) {}

    /** @return array{0: int, 1: int} [count, seconds left in the window] */
    public function count(string $key): array
    {
        $rec = $this->cache->get("tm:{$key}");
        if (! is_array($rec) || $rec['until'] <= time()) {
            return [0, 0];
        }

        return [(int) $rec['n'], $rec['until'] - time()];
    }

    public function record(string $key, int $window): int
    {
        $rec = $this->cache->get("tm:{$key}");
        if (! is_array($rec) || $rec['until'] <= time()) {
            $rec = ['n' => 0, 'until' => time() + $window];
        }
        $rec['n']++;
        $this->cache->put("tm:{$key}", $rec, max(1, $rec['until'] - time()));

        return $rec['n'];
    }

    public function assertUnder(string $key, int $max, string $message): void
    {
        [$n, $left] = $this->count($key);
        if ($n >= $max) {
            throw AuthFailure::rateLimited($message, $left);
        }
    }

    /** Count this hit; fail once more than $max happen in the window. */
    public function hit(string $key, int $max, int $window, string $message): void
    {
        $this->assertUnder($key, $max, $message);
        $this->record($key, $window);
    }

    /** At most one action per $seconds. */
    public function cooldown(string $key, int $seconds, string $message): void
    {
        $left = $this->cooldownLeft($key);
        if ($left > 0) {
            throw AuthFailure::rateLimited($message, $left);
        }
        $this->cache->put("tm:cd:{$key}", time() + $seconds, $seconds);
    }

    public function cooldownLeft(string $key): int
    {
        return max(0, (int) $this->cache->get("tm:cd:{$key}", 0) - time());
    }
}
