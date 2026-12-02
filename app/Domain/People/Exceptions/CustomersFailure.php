<?php

declare(strict_types=1);

namespace App\Domain\People\Exceptions;

use App\Http\Middleware\SpaAuthenticate;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * A customers / referrals rule refused the request. Rendered in the SPA error shape
 * `{ error: { code, message, meta } }`, or as a validation error when it names form fields.
 */
final class CustomersFailure extends RuntimeException
{
    /**
     * @param  array<string, string>  $fields
     */
    private function __construct(private readonly int $status, private readonly string $errorCode, string $message, private readonly array $fields = [])
    {
        parent::__construct($message);
    }

    public static function notFound(string $what): self
    {
        return new self(404, 'NOT_FOUND', "{$what} was not found.");
    }

    /** @param array<string, string> $fields */
    public static function conflict(string $message, array $fields = []): self
    {
        return new self(409, 'CONFLICT', $message, $fields);
    }

    public static function invalidLink(): self
    {
        return new self(404, 'NOT_FOUND', 'Invalid referral link.');
    }

    public static function forbidden(string $message): self
    {
        return new self(403, 'FORBIDDEN', $message);
    }

    public static function badRequest(string $message): self
    {
        return new self(400, 'BAD_REQUEST', $message);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function render(): Response
    {
        if ($this->fields !== []) {
            return response()->json([
                'message' => $this->getMessage(),
                'errors' => array_map(static fn (string $m): array => [$m], $this->fields),
            ], 422);
        }

        return SpaAuthenticate::error($this->status, $this->errorCode, $this->getMessage());
    }
}
