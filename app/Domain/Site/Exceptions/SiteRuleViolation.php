<?php

declare(strict_types=1);

namespace App\Domain\Site\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** A Site pages rule was broken (address taken, app page can't be deleted…): rendered in the SPA's error shape. */
final class SiteRuleViolation extends RuntimeException
{
    /** @param array<string, string> $fields */
    public function __construct(private readonly int $status, private readonly string $errorCode, string $message, private readonly array $fields = [])
    {
        parent::__construct($message);
    }

    /** @param array<string, string> $fields */
    public static function invalid(string $message, array $fields): self
    {
        return new self(422, 'VALIDATION_FAILED', $message, $fields);
    }

    /** @param array<string, string> $fields */
    public static function conflict(string $message, array $fields = []): self
    {
        return new self(409, 'CONFLICT', $message, $fields);
    }

    public static function badRequest(string $message): self
    {
        return new self(400, 'BAD_REQUEST', $message);
    }

    public static function notFound(string $what): self
    {
        return new self(404, 'NOT_FOUND', "{$what} was not found.");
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
