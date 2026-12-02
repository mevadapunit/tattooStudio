<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\AuthPolicy;
use App\Domain\Auth\DTOs\LoginOutcome;
use App\Domain\Auth\Enums\AccountType;
use App\Domain\Auth\Enums\LoginRole;
use App\Domain\Auth\Enums\OtpPurpose;
use App\Domain\Auth\Exceptions\AuthFailure;
use App\Domain\Auth\Services\AuthMailer;
use App\Domain\Auth\Services\LoginAttemptLimiter;
use App\Domain\Auth\Services\LoginChallenges;
use App\Domain\Auth\Services\OneTimeCodes;
use App\Domain\Auth\Services\SessionAuthenticator;
use App\Domain\Auth\Services\TrustedDevices;
use App\Domain\Auth\Support\EmailMask;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Email or username + password (tattoome-next POST /auth/login). One email can belong to several
 * account types; the panel picked on /sign-in is tried first, then admin, sales, artist, customer.
 */
final class AttemptPasswordLogin
{
    private const DUMMY_HASH = '$2y$10$usesomesillystringforsaltgVnHr7dN8bW2pLqY6yD3sQ0T5u4e';

    public function __construct(
        private readonly Hasher $hasher,
        private readonly LoginAttemptLimiter $limiter,
        private readonly LoginChallenges $challenges,
        private readonly TrustedDevices $trusted,
        private readonly OneTimeCodes $codes,
        private readonly AuthMailer $mailer,
        private readonly SessionAuthenticator $sessions,
    ) {}

    public function handle(Request $request, string $identifier, string $password, ?LoginRole $role, bool $remember): LoginOutcome
    {
        $ip = (string) $request->ip();
        $this->limiter->assertIpAllowed($ip);

        $candidates = $this->candidates($identifier, $role?->accountType());
        if ($candidates->isEmpty()) {
            $this->hasher->check($password, self::DUMMY_HASH);
            $this->limiter->recordIpFailure($ip);
            throw AuthFailure::of(422, 'INVALID_CREDENTIALS', 'Incorrect email/username or password.');
        }

        $open = $candidates->reject(fn (User $u): bool => $this->limiter->lockedFor($u) > 0)->values();
        $user = $open->first(fn (User $u): bool => $this->hasher->check($password, (string) $u->password));
        if (! $user) {
            $this->failed($ip, $open, $candidates);
        }

        $this->limiter->clear($user);
        $this->assertVerified($user);

        if ($user->two_factor_enabled_at && ! $this->trusted->isTrusted($request, $user->id)) {
            return new LoginOutcome($user, [
                'challenge' => $this->challenges->create($user, $remember),
                'methods' => ['app' => (bool) $user->two_factor_secret, 'email' => true],
                'emailHint' => EmailMask::mask($user->email),
            ]);
        }

        $this->sessions->signIn($request, $user, $remember);

        return new LoginOutcome($user);
    }

    /** @return Collection<int, User> */
    private function candidates(string $identifier, ?AccountType $preferred): Collection
    {
        $order = AccountType::values();
        if ($preferred) {
            $order = array_values(array_unique([$preferred->value, ...$order]));
        }

        return User::query()->whereIn('type', AccountType::values())
            ->where(fn ($q) => $q->where('email', strtolower($identifier))->orWhere('username', $identifier))
            ->get()
            ->sortBy(fn (User $u): int|false => array_search($u->type, $order, true))
            ->values();
    }

    /**
     * @param  Collection<int, User>  $open
     * @param  Collection<int, User>  $all
     */
    private function failed(string $ip, Collection $open, Collection $all): never
    {
        if ($open->isEmpty()) {
            throw AuthFailure::locked($this->limiter->lockedFor($all->first()));
        }
        $this->limiter->recordIpFailure($ip);
        $left = $open->map(fn (User $u): int => $this->limiter->recordAccountFailure($u))->first();
        if ($left === 0) {
            throw AuthFailure::locked(AuthPolicy::LOCK_SECONDS);
        }
        throw AuthFailure::of(422, 'INVALID_CREDENTIALS', "Incorrect email/username or password. {$left} attempt".($left === 1 ? '' : 's').' left.');
    }

    /** New sign-ups verify their email first (the password was right, so naming the address is safe). */
    private function assertVerified(User $user): void
    {
        if (! $user->email_verification_pending) {
            return;
        }
        try {
            $issued = $this->codes->issue(OtpPurpose::VerifyEmail->value, $user->email);
            $this->mailer->otp($user->email, $user->name, $issued->code, OtpPurpose::VerifyEmail);
            $wait = $issued->resendIn;
        } catch (AuthFailure) {
            $wait = max(1, $this->codes->resendIn(OtpPurpose::VerifyEmail->value, $user->email));
        }
        throw AuthFailure::of(403, 'EMAIL_NOT_VERIFIED', 'Please verify your email. We sent you a code.', ['email' => $user->email, 'retryAfter' => $wait]);
    }
}
