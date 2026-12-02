<?php

declare(strict_types=1);

namespace App\Domain\Money\Exceptions;

use App\Http\Middleware\SpaAuthenticate;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/** A money rule refused the request; rendered in the SPA error shape `{ error: { code, message, meta } }`. */
final class MoneyFailure extends RuntimeException
{
    /** @param array<string, mixed> $meta */
    private function __construct(private readonly int $status, private readonly string $errorCode, string $message, private readonly array $meta = [])
    {
        parent::__construct($message);
    }

    public static function notFound(string $what): self
    {
        return new self(404, 'NOT_FOUND', "{$what} was not found.");
    }

    public static function badRequest(string $message): self
    {
        return new self(400, 'BAD_REQUEST', $message);
    }

    /** @param array<string, mixed> $meta */
    public static function conflict(string $message, array $meta = []): self
    {
        return new self(409, 'CONFLICT', $message, $meta);
    }

    /** @param array<string, string> $fields messages shown under the inputs */
    public static function invalid(string $message, array $fields): self
    {
        return new self(422, 'VALIDATION_FAILED', $message, ['fields' => $fields]);
    }

    public function render(): Response
    {
        if (isset($this->meta['fields'])) {
            return response()->json(['message' => $this->getMessage(), 'errors' => array_map(static fn (string $m): array => [$m], $this->meta['fields'])], 422);
        }

        return SpaAuthenticate::error($this->status, $this->errorCode, $this->getMessage(), $this->meta);
    }
}
