<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\AuthPolicy;
use App\Domain\Auth\DTOs\BackupCodes;
use App\Domain\Auth\DTOs\SecondFactorResult;
use App\Domain\Auth\DTOs\SentCode;
use App\Domain\Auth\Enums\OtpPurpose;
use App\Domain\Auth\Enums\TwoFactorMethod;
use App\Domain\Auth\Support\EmailMask;
use App\Models\User;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;

/**
 * Two-step login on users (tattoome-next modules/auth/two-factor.ts): two_factor_secret (encrypted),
 * two_factor_enabled_at, two_factor_backup_codes (JSON list of sha256 hashes). On without a secret
 * means email codes only. Roles in config('spa_auth.require_2fa_roles') (default ADMIN,SALES) must use it.
 */
final class TwoFactorService
{
    private const BACKUP_ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    public function __construct(
        private readonly Totp $totp,
        private readonly OneTimeCodes $codes,
        private readonly AttemptLimiter $limiter,
        private readonly AuthMailer $mailer,
        private readonly Encrypter $encrypter,
        private readonly Cache $cache,
    ) {}

    public function requiredFor(?string $role): bool
    {
        $roles = array_filter(array_map('trim', explode(',', strtoupper((string) config('spa_auth.require_2fa_roles', '')))));

        return $role !== null && in_array(strtoupper($role), $roles, true);
    }

    public function method(User $user): ?TwoFactorMethod
    {
        if (! $user->two_factor_enabled_at) {
            return null;
        }

        return $user->two_factor_secret ? TwoFactorMethod::App : TwoFactorMethod::Email;
    }

    public function encrypt(string $secret): string
    {
        return $this->encrypter->encryptString($secret);
    }

    public function decrypt(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        try {
            return $this->encrypter->decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return list<string> */
    public function backupHashes(User $user): array
    {
        $v = json_decode((string) $user->two_factor_backup_codes, true);

        return is_array($v) ? array_values(array_filter($v, 'is_string')) : [];
    }

    public function newBackupCodes(): BackupCodes
    {
        $codes = [];
        while (count($codes) < AuthPolicy::BACKUP_CODES) {
            $c = '';
            for ($i = 0; $i < 8; $i++) {
                $c .= self::BACKUP_ALPHABET[random_int(0, strlen(self::BACKUP_ALPHABET) - 1)];
            }
            $codes[substr($c, 0, 4).'-'.substr($c, 4)] = true;
        }
        $codes = array_keys($codes);

        return new BackupCodes($codes, array_map(fn (string $c): string => $this->hashBackup($c), $codes));
    }

    /** An authenticator code, refusing one already used (replay inside its 90-second life). */
    public function checkTotp(int $userId, string $secret, string $code): bool
    {
        $step = $this->totp->verify($secret, $code);

        return $step !== null && $this->cache->add("tm:2fa:used:{$userId}:{$step}", 1, Totp::PERIOD * 4);
    }

    /** Email a 6-digit code (one a minute, 5 an hour). */
    public function sendEmailCode(User $user, OtpPurpose $purpose): SentCode
    {
        $issued = $this->codes->issue('2fa', "user:{$user->id}", 'Please wait a minute before asking for another code.', 'Too many codes requested. Try again later or use another way to sign in.');
        $this->mailer->otp($user->email, $user->name, $issued->code, $purpose);

        return new SentCode(EmailMask::mask($user->email), $issued->resendIn);
    }

    public function checkEmailCode(User $user, string $code): bool
    {
        return $this->codes->check('2fa', "user:{$user->id}", $code);
    }

    /** Authenticator, emailed or backup code (a backup code is used up). */
    public function verify(User $user, string $code): ?SecondFactorResult
    {
        $clean = (string) preg_replace('/\s+/', '', $code);
        if (preg_match('/^\d{6}$/', $clean)) {
            $secret = $this->decrypt($user->two_factor_secret);
            if ($secret && $this->checkTotp($user->id, $secret, $clean)) {
                return new SecondFactorResult('totp');
            }

            return $this->checkEmailCode($user, $clean) ? new SecondFactorResult('email') : null;
        }

        return preg_match('/^[a-z0-9]{4}-?[a-z0-9]{4}$/i', $clean) ? $this->useBackupCode($user, $clean) : null;
    }

    private function useBackupCode(User $user, string $code): ?SecondFactorResult
    {
        $hashes = $this->backupHashes($user);
        $i = array_search($this->hashBackup($code), $hashes, true);
        if ($i === false) {
            return null;
        }
        array_splice($hashes, $i, 1);
        $left = json_encode(array_values($hashes));
        // Only if the stored list is unchanged, so one code can't be spent twice at once.
        $updated = DB::table('users')->where('id', $user->id)->where('two_factor_backup_codes', $user->two_factor_backup_codes)
            ->update(['two_factor_backup_codes' => $left]);
        if ($updated !== 1) {
            return null;
        }
        $user->two_factor_backup_codes = $left;

        return new SecondFactorResult('backup', count($hashes));
    }

    private function hashBackup(string $code): string
    {
        return hash('sha256', strtolower(str_replace(['-', ' '], '', trim($code))));
    }
}
