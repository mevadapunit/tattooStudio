<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\AuthPolicy;
use App\Domain\Auth\DTOs\BackupCodes;
use App\Domain\Auth\Enums\TwoFactorMethod;
use App\Domain\Auth\Exceptions\AuthFailure;
use App\Models\User;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Hashing\Hasher;

/**
 * Settings › Two-step login (tattoome-next /auth/2fa/*): authenticator setup, email codes, turning it
 * off and new backup codes. Every change needs the password (and a code where the reference asks).
 */
final class TwoFactorSettings
{
    public function __construct(
        private readonly TwoFactorService $twoFactor,
        private readonly Totp $totp,
        private readonly TrustedDevices $trusted,
        private readonly AuthMailer $mailer,
        private readonly Hasher $hasher,
        private readonly Cache $cache,
    ) {}

    /** @return array{secret: string, otpauthUri: string, expiresIn: int} */
    public function startAppSetup(User $user): array
    {
        $secret = $this->totp->newSecret();
        $this->cache->put($this->setupKey($user), $this->twoFactor->encrypt($secret), AuthPolicy::SETUP_TTL);

        return ['secret' => $secret, 'otpauthUri' => $this->totp->uri($secret, $user->email), 'expiresIn' => AuthPolicy::SETUP_TTL];
    }

    /** Confirm the new authenticator (moving from another app needs a code from it). */
    public function enableApp(User $user, string $code, string $password, ?string $currentCode): BackupCodes
    {
        $pending = $this->twoFactor->decrypt($this->cache->get($this->setupKey($user)));
        if (! $pending) {
            throw AuthFailure::of(422, 'OTP_EXPIRED', 'Setup timed out. Please start again.');
        }
        $this->checkPassword($user, $password);
        $replacing = $user->two_factor_enabled_at && $user->two_factor_secret;
        if ($replacing) {
            if (trim((string) $currentCode) === '') {
                throw AuthFailure::of(422, 'VALIDATION_FAILED', 'Enter a code from your current authenticator app.', ['fields' => ['currentCode' => 'Enter the code from your current app']]);
            }
            if (! $this->twoFactor->verify($user, (string) $currentCode)) {
                throw $this->wrongCode('currentCode');
            }
        }
        if (! $this->twoFactor->checkTotp($user->id, $pending, $code)) {
            throw $this->wrongCode();
        }

        $wasOn = (bool) $user->two_factor_enabled_at;
        $codes = $this->twoFactor->newBackupCodes();
        $user->forceFill([
            'two_factor_secret' => $this->twoFactor->encrypt($pending),
            'two_factor_enabled_at' => now(),
            'two_factor_backup_codes' => json_encode($codes->hashes),
        ])->save();
        $this->cache->forget($this->setupKey($user));
        $this->trusted->forget($user->id);
        $wasOn ? $this->mailer->backupCodes($user->email, $user->name) : $this->mailer->twoFactorEnabled($user->email, $user->name, TwoFactorMethod::App->value);

        return $codes;
    }

    /** Turn on email codes (new backup codes), or drop the authenticator app and keep email codes (null). */
    public function enableEmail(User $user, string $code, string $password): ?BackupCodes
    {
        if ($this->twoFactor->method($user) === TwoFactorMethod::Email) {
            throw AuthFailure::of(409, 'CONFLICT', 'You already use email codes.');
        }
        $this->checkPassword($user, $password);
        if (! $this->twoFactor->checkEmailCode($user, $code)) {
            throw $this->wrongCode();
        }
        $this->trusted->forget($user->id);
        if ($user->two_factor_enabled_at) {
            $user->forceFill(['two_factor_secret' => null])->save();

            return null;
        }
        $codes = $this->twoFactor->newBackupCodes();
        $user->forceFill(['two_factor_secret' => null, 'two_factor_enabled_at' => now(), 'two_factor_backup_codes' => json_encode($codes->hashes)])->save();
        $this->mailer->twoFactorEnabled($user->email, $user->name, TwoFactorMethod::Email->value);

        return $codes;
    }

    public function disable(User $user, string $role, string $password, string $code): void
    {
        if ($this->twoFactor->requiredFor($role)) {
            throw AuthFailure::of(403, 'FORBIDDEN', "Two-step login is required for your role and can't be turned off. You can move it to a new app or make new backup codes instead.");
        }
        if (! $user->two_factor_enabled_at) {
            throw AuthFailure::of(409, 'CONFLICT', 'Two-step login is already off.');
        }
        $this->confirm($user, $password, $code);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_enabled_at' => null, 'two_factor_backup_codes' => null])->save();
        $this->trusted->forget($user->id);
        $this->mailer->twoFactorDisabled($user->email, $user->name);
    }

    public function regenerateBackupCodes(User $user, string $password, string $code): BackupCodes
    {
        if (! $user->two_factor_enabled_at) {
            throw AuthFailure::of(409, 'CONFLICT', 'Turn on two-step login first.');
        }
        $this->confirm($user, $password, $code);
        $codes = $this->twoFactor->newBackupCodes();
        $user->forceFill(['two_factor_backup_codes' => json_encode($codes->hashes)])->save();
        $this->mailer->backupCodes($user->email, $user->name);

        return $codes;
    }

    private function confirm(User $user, string $password, string $code): void
    {
        $this->checkPassword($user, $password);
        if (! $this->twoFactor->verify($user, $code)) {
            throw $this->wrongCode();
        }
    }

    private function checkPassword(User $user, string $password): void
    {
        if (! $this->hasher->check($password, (string) $user->password)) {
            throw AuthFailure::of(422, 'VALIDATION_FAILED', 'Your password is incorrect.', ['fields' => ['password' => 'Incorrect password']]);
        }
    }

    private function wrongCode(string $field = 'code'): AuthFailure
    {
        return AuthFailure::wrongCode("That code didn't work. Check the code and try again.", $field);
    }

    private function setupKey(User $user): string
    {
        return "tm:2fa:setup:{$user->id}";
    }
}
