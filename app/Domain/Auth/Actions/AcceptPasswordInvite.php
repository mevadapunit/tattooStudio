<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Services\PasswordInvites;
use App\Domain\Auth\Services\SessionRegistry;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionInterface;

/** /set-password/{token}: saves the password, uses up the link and signs out any old sessions. */
final class AcceptPasswordInvite
{
    public function __construct(
        private readonly PasswordInvites $invites,
        private readonly Hasher $hasher,
        private readonly SessionRegistry $sessions,
        private readonly ConnectionInterface $db,
    ) {}

    public function handle(string $token, string $password): User
    {
        ['invite' => $invite, 'user' => $user] = $this->invites->findValid($token);
        $this->db->transaction(function () use ($invite, $user, $password): void {
            $user->forceFill([
                'password' => $this->hasher->make($password),
                'email_verified_at' => now(),
                'email_verification_pending' => false,
                'failed_login_count' => 0,
                'locked_until' => null,
            ])->save();
            $invite->forceFill(['used_at' => now()])->save();
        });
        $this->sessions->revokeAll($user->id);

        return $user;
    }
}
