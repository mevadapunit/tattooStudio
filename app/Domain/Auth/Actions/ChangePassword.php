<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Services\AuthMailer;
use App\Domain\Auth\Services\SessionRegistry;
use App\Domain\Auth\Services\TrustedDevices;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Request;

/** Settings › Change password: this browser stays signed in, every other one is signed out. */
final class ChangePassword
{
    public function __construct(
        private readonly Hasher $hasher,
        private readonly SessionRegistry $sessions,
        private readonly TrustedDevices $trusted,
        private readonly AuthMailer $mailer,
    ) {}

    public function handle(Request $request, User $user, string $password): void
    {
        $user->forceFill(['password' => $this->hasher->make($password)])->save();
        $this->sessions->revokeOthers($request, $user->id);
        $this->trusted->forget($user->id);
        $this->mailer->passwordChanged($user->email, $user->name);
    }
}
