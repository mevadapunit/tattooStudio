<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Enums\AccountType;
use App\Domain\Auth\Enums\OtpPurpose;
use App\Domain\Auth\Services\AuthMailer;
use App\Domain\Auth\Services\OneTimeCodes;
use App\Domain\Auth\Services\SessionRegistry;
use App\Domain\Auth\Services\TrustedDevices;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;

/**
 * The code proves the email, so the new password is set on every account with that email (an
 * artist can also be a customer). Clears lockouts, signs every browser out, emails a notice.
 */
final class ResetPassword
{
    public function __construct(
        private readonly OneTimeCodes $codes,
        private readonly Hasher $hasher,
        private readonly SessionRegistry $sessions,
        private readonly TrustedDevices $trusted,
        private readonly AuthMailer $mailer,
    ) {}

    public function handle(string $email, string $code, string $password): void
    {
        $this->codes->consume(OtpPurpose::ResetPassword->value, $email, $code);
        $users = User::query()->where('email', $email)->whereIn('type', AccountType::values())->get();
        $hash = $this->hasher->make($password);
        foreach ($users as $user) {
            $user->forceFill([
                'password' => $hash,
                'failed_login_count' => 0,
                'locked_until' => null,
                'email_verification_pending' => false,
                'auth_code' => null,
                'auth_code_expires_at' => null,
            ])->save();
            $this->sessions->revokeAll($user->id);
            $this->trusted->forget($user->id);
        }
        if ($users->isNotEmpty()) {
            $this->mailer->passwordChanged($email, $users->first()->name);
        }
    }
}
