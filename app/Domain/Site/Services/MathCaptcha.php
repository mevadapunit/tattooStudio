<?php

declare(strict_types=1);

namespace App\Domain\Site\Services;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

/** "Security check: 23 + 41 = ?" for the website's small forms; answers stay in the session, one use per id. */
final class MathCaptcha
{
    private const KEY = 'site_math_captcha';

    private const KEEP = 10;

    public function __construct(private readonly Session $session) {}

    /** @return array{id: string, question: string} */
    public function issue(): array
    {
        $a = random_int(10, 49);
        $b = random_int(1, 49);
        $id = Str::random(16);
        $list = array_slice((array) $this->session->get(self::KEY, []), -(self::KEEP - 1), null, true);
        $list[$id] = $a + $b;
        $this->session->put(self::KEY, $list);

        return ['id' => $id, 'question' => "{$a} + {$b}"];
    }

    /** True when the answer is right; the question is used up either way. */
    public function check(string $id, string $answer): bool
    {
        $list = (array) $this->session->get(self::KEY, []);
        $expected = $list[$id] ?? null;
        unset($list[$id]);
        $this->session->put(self::KEY, $list);

        return $expected !== null && ctype_digit($answer) && (int) $answer === (int) $expected;
    }
}
