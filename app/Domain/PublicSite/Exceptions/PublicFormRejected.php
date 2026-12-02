<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Exceptions;

use App\Http\Middleware\SpaAuthenticate;
use Illuminate\Http\Exceptions\HttpResponseException;

/** A public form refused for a business rule (too many sends from one email, a bad upload, mail not set up). */
final class PublicFormRejected extends HttpResponseException
{
    public static function rateLimited(string $message): self
    {
        return new self(SpaAuthenticate::error(429, 'RATE_LIMITED', $message));
    }

    public static function field(string $field, string $message): self
    {
        return new self(response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422));
    }

    public static function unavailable(string $message): self
    {
        return new self(SpaAuthenticate::error(503, 'NOT_CONFIGURED', $message));
    }
}
