<?php

declare(strict_types=1);

namespace App\Domain\Auth\Exceptions;

use App\Http\Middleware\SpaAuthenticate;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * An auth error in the SPA's shapes: `{ error: { code, message, meta } }`, or Laravel's 422
 * `{ message, errors }` for a single field (lib/api.js maps that to `e.fields`).
 */
final class AuthFailure extends HttpResponseException
{
    /** @param array<string, mixed> $meta */
    public static function of(int $status, string $code, string $message, array $meta = []): self
    {
        return new self(SpaAuthenticate::error($status, $code, $message, $meta));
    }

    public static function field(string $field, string $message): self
    {
        return new self(response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422));
    }

    public static function rateLimited(string $message, int $retryAfter): self
    {
        return self::of(429, 'RATE_LIMITED', $message, ['retryAfter' => max(1, $retryAfter)]);
    }

    public static function locked(int $retryAfter): self
    {
        return self::of(423, 'ACCOUNT_LOCKED', 'Account temporarily locked after too many failed attempts.', ['retryAfter' => max(1, $retryAfter)]);
    }

    public static function wrongCode(string $message, string $field = 'code', string $fieldMessage = 'Incorrect code'): self
    {
        return self::of(422, 'OTP_INVALID', $message, ['fields' => [$field => $fieldMessage]]);
    }

    public static function expired(string $message): self
    {
        return self::of(422, 'OTP_EXPIRED', $message, ['fields' => ['code' => $message]]);
    }
}
