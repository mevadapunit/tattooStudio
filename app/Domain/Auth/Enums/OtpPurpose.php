<?php

declare(strict_types=1);

namespace App\Domain\Auth\Enums;

/** What an emailed 6-digit code is for (decides the email wording). */
enum OtpPurpose: string
{
    case VerifyEmail = 'verify_email';
    case Login = 'login';
    case TwoStep = 'two_step';
    case ResetPassword = 'reset_password';
}
