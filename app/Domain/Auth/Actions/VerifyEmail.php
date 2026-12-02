<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Enums\OtpPurpose;
use App\Domain\Auth\Exceptions\AuthFailure;
use App\Domain\Auth\Services\OneTimeCodes;
use App\Domain\Auth\Services\SessionAuthenticator;
use App\Mail\CustomerRegisterSuccessMail;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;

/** The emailed code verifies a new account, sends the welcome email and signs it in. */
final class VerifyEmail
{
    public function __construct(
        private readonly OneTimeCodes $codes,
        private readonly SessionAuthenticator $sessions,
        private readonly Mailer $mail,
        private readonly LoggerInterface $log,
    ) {}

    public function handle(Request $request, string $email, string $code): User
    {
        $this->codes->consume(OtpPurpose::VerifyEmail->value, $email, $code);
        $user = User::query()->where('email', $email)->where('email_verification_pending', true)->latest('id')->first()
            ?? throw AuthFailure::of(422, 'OTP_EXPIRED', 'This email is already verified. Sign in to continue.');

        $user->forceFill(['email_verification_pending' => false, 'email_verified_at' => now()])->save();
        if ($user->type === 'customer') {
            try {
                $this->mail->to($user->email)->send(new CustomerRegisterSuccessMail($user->name, 'Welcome to TattooMe – Your Ink Journey Starts Here'));
            } catch (\Throwable $e) {
                $this->log->error('Welcome email failed: '.$e->getMessage());
            }
        }
        $this->sessions->signIn($request, $user);

        return $user;
    }
}
