<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Services;

use App\Domain\PublicSite\Exceptions\PublicFormRejected;
use Illuminate\Cache\RateLimiter;

/** Per-email daily caps on the public forms (tattoome-next lib/throttle hit()), on top of the per-IP route throttle. */
final class SubmissionLimiter
{
    private const DAY = 86_400;

    public function __construct(private readonly RateLimiter $limiter) {}

    public function hit(string $form, string $email, int $max, string $message): void
    {
        $key = "public-form:{$form}:".strtolower(trim($email));
        if ($this->limiter->tooManyAttempts($key, $max)) {
            throw PublicFormRejected::rateLimited($message);
        }
        $this->limiter->hit($key, self::DAY);
    }
}
