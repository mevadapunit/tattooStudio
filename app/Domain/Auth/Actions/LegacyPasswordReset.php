<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Exceptions\AuthFailure;
use App\Mail\ArtistResetPasswordMail;
use App\Mail\CustomerResetPasswordMail;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Validation\ValidationException;
use Psr\Log\LoggerInterface;

/**
 * The older emailed-link reset (POST /forgot-password, /reset-password), kept for links already sent:
 * artist and customer accounts, 10-minute code on users.auth_code (User::generateAuthCode).
 */
final class LegacyPasswordReset
{
    public function __construct(private readonly Mailer $mail, private readonly Hasher $hasher, private readonly LoggerInterface $log) {}

    public function sendLink(string $role, string $email): void
    {
        $types = $role === 'artist' ? ['artist'] : ['customer', 'Walk-In'];
        $user = User::query()->where('email', $email)->whereIn('type', $types)->first();
        if (! $user) {
            $label = $role === 'artist' ? 'Artist' : 'customer';
            throw ValidationException::withMessages(['email' => "No {$label} account found with this email."]);
        }

        $url = url('/reset-password').'?'.http_build_query(['code' => $user->generateAuthCode(), 'role' => $role]);
        $message = $role === 'artist'
            ? new ArtistResetPasswordMail($user->name, 'Reset Password', $url)
            : new CustomerResetPasswordMail($user->name, 'Reset Password', $url);
        try {
            $this->mail->to($user->email)->send($message);
        } catch (\Throwable $e) {
            $this->log->error('SPA reset mail failed: '.$e->getMessage());
            throw AuthFailure::of(502, 'MAIL_FAILED', 'Failed to send reset email. Please try again.');
        }
    }

    public function reset(string $code, string $password): void
    {
        $user = User::query()->where('auth_code', $code)->first();
        if (! $user || ! $user->auth_code_expires_at || $user->auth_code_expires_at < now('America/Los_Angeles')) {
            throw ValidationException::withMessages(['code' => 'Invalid or expired password reset link. Please request a new one.']);
        }
        $user->update(['password' => $this->hasher->make($password), 'auth_code' => null, 'auth_code_expires_at' => null]);
    }
}
