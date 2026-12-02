<?php

declare(strict_types=1);

namespace App\Domain\Customer\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** A booking rule was broken (slot taken, nothing to pay, …): rendered in the SPA error shape. */
final class CustomerRuleViolation extends RuntimeException
{
    /** @param array<string, string> $fields */
    public function __construct(private readonly int $status, private readonly string $errorCode, string $message, private readonly array $fields = [])
    {
        parent::__construct($message);
    }

    /** @param array<string, string> $fields */
    public static function badRequest(string $message, array $fields = []): self
    {
        return new self(400, 'BAD_REQUEST', $message, $fields);
    }

    /** @param array<string, string> $fields */
    public static function conflict(string $message, array $fields = []): self
    {
        return new self(409, 'CONFLICT', $message, $fields);
    }

    /** @param array<string, string> $fields */
    public static function invalid(string $message, array $fields): self
    {
        return new self(422, 'VALIDATION_FAILED', $message, $fields);
    }

    public static function notFound(string $what): self
    {
        return new self(404, 'NOT_FOUND', "{$what} was not found.");
    }

    public function status(): int
    {
        return $this->status;
    }

    public function render(): JsonResponse
    {
        if ($this->status === 422) {
            return response()->json(['message' => $this->getMessage(), 'errors' => array_map(fn (string $m): array => [$m], $this->fields)], 422);
        }

        return response()->json(['error' => array_filter([
            'code' => $this->errorCode,
            'message' => $this->getMessage(),
            'meta' => $this->fields ? ['fields' => $this->fields] : null,
        ])], $this->status);
    }
}
