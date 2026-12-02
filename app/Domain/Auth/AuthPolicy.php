<?php

declare(strict_types=1);

namespace App\Domain\Auth;

/** Policy numbers from tattoome-next (packages/shared limits.ts, two-factor.ts). */
final class AuthPolicy
{
    public const OTP_TTL = 600;

    public const OTP_RESEND = 60;

    public const OTP_PER_HOUR = 5;

    public const OTP_VERIFY_ATTEMPTS = 5;

    public const MAX_FAILURES = 5;

    public const LOCK_SECONDS = 900;

    public const MAX_FAILURES_PER_IP = 30;

    public const IP_WINDOW = 900;

    public const STUDIO_MAX_FAILURES = 10;

    public const CHALLENGE_TTL = 300;

    public const CHALLENGE_ATTEMPTS = 5;

    public const SETUP_TTL = 600;

    public const BACKUP_CODES = 10;

    public const TRUST_DAYS = 30;

    public const IP_MESSAGE = 'Too many failed sign-in attempts from your network. Please wait and try again.';
}
