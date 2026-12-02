<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Exceptions\AuthFailure;
use App\Models\Spa\Auth\PasswordInvite;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Set-password invites for accounts staff create (artists, sales, customers), so no password is ever
 * sent in an email. Other modules call `send($user, 'artist'|'sales'|'customer')`, or `link($email)`
 * to put the URL in their own email. A new link replaces the earlier unused ones.
 */
final class PasswordInvites
{
    public const TTL_DAYS = 7;

    public function __construct(private readonly AuthMailer $mailer) {}

    public function link(string $email): string
    {
        $token = Str::random(48);
        PasswordInvite::query()->where('email', $email)->whereNull('used_at')->update(['used_at' => now()]);
        PasswordInvite::query()->create(['email' => $email, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(self::TTL_DAYS), 'created_at' => now()]);

        return url("/set-password/{$token}");
    }

    public function send(User $user, string $role, bool $resend = false): void
    {
        $this->mailer->setPasswordInvite($user->email, $user->name, $this->link($user->email), $role, $resend);
    }

    /** @return array{invite: PasswordInvite, user: User} */
    public function findValid(string $token): array
    {
        $invite = PasswordInvite::query()->where('token_hash', hash('sha256', $token))->first();
        if (! $invite || $invite->used_at) {
            throw AuthFailure::of(404, 'NOT_FOUND', 'This link has already been used or is no longer valid.');
        }
        if ($invite->expires_at->isPast()) {
            throw AuthFailure::of(410, 'OTP_EXPIRED', 'This link has expired. Ask your account manager to send a new one, or use “Forgot password”.');
        }
        $user = User::query()->where('email', $invite->email)->whereIn('type', ['admin', 'sales', 'artist', 'customer'])->oldest('id')->first();
        if (! $user || (string) $user->status === '0') {
            throw AuthFailure::of(404, 'NOT_FOUND', 'This link is no longer valid.');
        }

        return ['invite' => $invite, 'user' => $user];
    }
}
