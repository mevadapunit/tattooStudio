<?php

declare(strict_types=1);

namespace App\Domain\Auth\DTOs;

use App\Models\User;

/** Password accepted: either signed in, or the second step (two-step login) is needed. */
final readonly class LoginOutcome
{
    /** @param array{challenge: string, methods: array{app: bool, email: bool}, emailHint: string}|null $twoFactor */
    public function __construct(public User $user, public ?array $twoFactor = null) {}
}
