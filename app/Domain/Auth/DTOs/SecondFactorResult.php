<?php

declare(strict_types=1);

namespace App\Domain\Auth\DTOs;

/** A code passed: authenticator (totp), emailed code, or a backup code (with how many are left). */
final readonly class SecondFactorResult
{
    public function __construct(public string $method, public ?int $backupCodesLeft = null) {}
}
