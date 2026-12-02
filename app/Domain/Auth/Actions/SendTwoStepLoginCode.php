<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\DTOs\SentCode;
use App\Domain\Auth\Enums\OtpPurpose;
use App\Domain\Auth\Exceptions\AuthFailure;
use App\Domain\Auth\Services\LoginChallenges;
use App\Domain\Auth\Services\TwoFactorService;
use App\Models\User;

/** "Email me a code" on the second sign-in step. */
final class SendTwoStepLoginCode
{
    public function __construct(private readonly LoginChallenges $challenges, private readonly TwoFactorService $twoFactor) {}

    public function handle(string $token): SentCode
    {
        $challenge = $this->challenges->find($token)
            ?? throw AuthFailure::of(422, 'OTP_EXPIRED', 'This sign-in step has expired. Please sign in again.');
        $user = User::query()->find($challenge->userId)
            ?? throw AuthFailure::of(403, 'ACCOUNT_BLOCKED', "This account can't sign in right now. Please contact support.");

        return $this->twoFactor->sendEmailCode($user, OtpPurpose::Login);
    }
}
