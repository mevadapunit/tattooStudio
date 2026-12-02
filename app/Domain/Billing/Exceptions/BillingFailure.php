<?php

declare(strict_types=1);

namespace App\Domain\Billing\Exceptions;

use App\Http\Middleware\SpaAuthenticate;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/** A billing rule refused the request; rendered in the SPA error shape `{ error: { code, message, meta } }`. */
final class BillingFailure extends RuntimeException
{
    /** @param array<string, mixed> $meta */
    private function __construct(private readonly int $status, private readonly string $errorCode, string $message, private readonly array $meta = [])
    {
        parent::__construct($message);
    }

    /** @param array<string, string> $fields Field messages shown under the inputs. */
    public static function conflict(string $message, array $fields = []): self
    {
        return new self(409, 'CONFLICT', $message, $fields ? ['fields' => $fields] : []);
    }

    public static function notFound(string $what): self
    {
        return new self(404, 'NOT_FOUND', "{$what} was not found.");
    }

    public static function invalid(string $message, array $fields = []): self
    {
        return new self(422, 'VALIDATION', $message, $fields ? ['fields' => $fields] : []);
    }

    public static function of(int $status, string $code, string $message): self
    {
        return new self($status, $code, $message);
    }

    public function render(): Response
    {
        // Field messages go out as a Laravel validation error so forms show them under the inputs.
        if (isset($this->meta['fields'])) {
            return response()->json(['message' => $this->getMessage(), 'errors' => array_map(static fn (string $m): array => [$m], $this->meta['fields'])], 422);
        }

        return SpaAuthenticate::error($this->status, $this->errorCode, $this->getMessage(), $this->meta);
    }
}
