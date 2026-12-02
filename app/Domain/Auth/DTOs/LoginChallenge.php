<?php

declare(strict_types=1);

namespace App\Domain\Auth\DTOs;

final readonly class LoginChallenge
{
    public function __construct(public string $token, public int $userId, public bool $remember, public int $attempts) {}
}
