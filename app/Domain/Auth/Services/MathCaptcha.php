<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Exceptions\AuthFailure;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Math CAPTCHA (tattoome-next lib/captcha.ts): "23 + 41 = ?" with operands and answers 0–99. The
 * answer stays on the server for 10 minutes and every check uses it up, right or wrong.
 */
final class MathCaptcha
{
    public const WRONG = 'Wrong answer — please try the new question.';

    private const TTL = 600;

    public function __construct(private readonly Cache $cache) {}

    /** @return array{id: string, question: string} */
    public function create(): array
    {
        [$a, $op, $b, $answer] = $this->question();
        $id = bin2hex(random_bytes(16));
        $this->cache->put("tm:captcha:{$id}", $answer, self::TTL);

        return ['id' => $id, 'question' => "{$a} {$op} {$b}"];
    }

    public function verify(?string $id, mixed $answer): void
    {
        if (! $id || ! preg_match('/^[0-9a-f]{32}$/', $id)) {
            throw AuthFailure::field('captchaId', 'Please wait for the security question to load');
        }
        $answer = trim((string) $answer);
        if (! preg_match('/^\d{1,2}$/', $answer)) {
            throw AuthFailure::field('captchaAnswer', 'Please answer the security question');
        }
        $expected = $this->cache->pull("tm:captcha:{$id}");
        if ($expected === null) {
            throw AuthFailure::field('captchaAnswer', 'This question expired — please answer the new one.');
        }
        if ((int) $answer !== (int) $expected) {
            throw AuthFailure::field('captchaAnswer', self::WRONG);
        }
    }

    /** Early check when the visitor leaves the box: a right answer stays valid for the real submit. */
    public function precheck(?string $id, mixed $answer): void
    {
        $this->verify($id, $answer);
        $this->cache->put("tm:captcha:{$id}", (int) $answer, self::TTL);
    }

    /** @return array{0: int, 1: string, 2: int, 3: int} */
    private function question(): array
    {
        $op = ['+', '−', '×'][random_int(0, 2)];
        if ($op === '+') {
            $a = random_int(0, 99);
            $b = random_int(0, 99 - $a);

            return [$a, $op, $b, $a + $b];
        }
        if ($op === '−') {
            $a = random_int(0, 99);
            $b = random_int(0, $a);

            return [$a, $op, $b, $a - $b];
        }
        if (random_int(1, 10) > 1) {
            $a = random_int(2, 49);
            $b = random_int(2, intdiv(99, $a));
        } else {
            $a = random_int(0, 99);
            $b = random_int(0, 1);
        }
        if (random_int(0, 1) === 1) {
            [$a, $b] = [$b, $a];
        }

        return [$a, $op, $b, $a * $b];
    }
}
