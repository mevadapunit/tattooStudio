<?php

declare(strict_types=1);

namespace App\Domain\People\Exceptions;

use App\Http\Middleware\SpaAuthenticate;
use Illuminate\Http\Exceptions\HttpResponseException;

/** A people-area rule refused the request, in the SPA error shape `{ error: { code, message, meta } }`. */
final class PeopleFailure extends HttpResponseException
{
    /** @param array<string, mixed> $meta */
    public static function of(int $status, string $code, string $message, array $meta = []): self
    {
        return new self(SpaAuthenticate::error($status, $code, $message, $meta));
    }

    public static function notFound(string $what): self
    {
        return self::of(404, 'NOT_FOUND', "{$what} was not found.");
    }

    public static function forbidden(string $message): self
    {
        return self::of(403, 'FORBIDDEN', $message);
    }

    /** @param array<string, string> $fields */
    public static function conflict(string $message, array $fields = []): self
    {
        return self::of(409, 'CONFLICT', $message, $fields ? ['fields' => $fields] : []);
    }

    /** @param array<string, string> $fields */
    public static function invalid(string $message, array $fields = []): self
    {
        return self::of(422, 'VALIDATION_FAILED', $message, $fields ? ['fields' => $fields] : []);
    }
}
