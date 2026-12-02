<?php

declare(strict_types=1);

namespace App\Domain\Auth\DTOs;

final readonly class IssuedCode
{
    public function __construct(public string $code, public int $resendIn) {}
}
