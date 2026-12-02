<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\DTOs\IssuedCode;
use App\Domain\Auth\Enums\OtpPurpose;
use App\Domain\Auth\Services\AuthMailer;
use App\Domain\Auth\Services\OneTimeCodes;
use App\Models\User;

/** Resend the verification code. Same answer whether or not the email has an account waiting. */
final class SendVerificationCode
{
    public function __construct(private readonly OneTimeCodes $codes, private readonly AuthMailer $mailer) {}

    public function handle(string $email): IssuedCode
    {
        $issued = $this->codes->issue(OtpPurpose::VerifyEmail->value, $email);
        $user = User::query()->where('email', $email)->where('email_verification_pending', true)->first();
        if ($user) {
            $this->mailer->otp($user->email, $user->name, $issued->code, OtpPurpose::VerifyEmail);
        }

        return $issued;
    }
}
