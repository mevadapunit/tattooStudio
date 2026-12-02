<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\DTOs\IssuedCode;
use App\Domain\Auth\Enums\AccountType;
use App\Domain\Auth\Enums\OtpPurpose;
use App\Domain\Auth\Services\AuthMailer;
use App\Domain\Auth\Services\OneTimeCodes;
use App\Models\User;

/** Forgot password, every role: a 6-digit code, same answer whether or not the email has an account. */
final class SendPasswordResetCode
{
    public function __construct(private readonly OneTimeCodes $codes, private readonly AuthMailer $mailer) {}

    public function handle(string $email): IssuedCode
    {
        $issued = $this->codes->issue(OtpPurpose::ResetPassword->value, $email);
        $user = User::query()->where('email', $email)->whereIn('type', AccountType::values())->oldest('id')->first();
        if ($user) {
            $this->mailer->otp($user->email, $user->name, $issued->code, OtpPurpose::ResetPassword);
        }

        return $issued;
    }
}
