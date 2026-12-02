<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Auth;

use App\Domain\Auth\Mail\SecurityMail;
use App\Domain\Auth\Services\Totp;
use App\Models\User;
use App\Providers\Spa\AuthServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Shared set-up for the auth area: its provider, an array cache, faked mail and account helpers. */
abstract class AuthTestCase extends TestCase
{
    use RefreshDatabase;

    protected const PASSWORD = 'Demo1234!';

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'spa_auth.require_2fa_roles' => 'ADMIN,SALES']);
        $this->app->register(AuthServiceProvider::class);
        Cache::flush();
        Mail::fake();
    }

    /** @param array<string, mixed> $attributes */
    protected function account(string $type = 'customer', array $attributes = []): User
    {
        $user = User::factory()->create(['type' => $type, 'status' => 1, 'username' => 'u_'.Str::lower(Str::random(8)), 'password' => bcrypt(self::PASSWORD)]);
        $user->forceFill($attributes)->save();

        return $user->fresh();
    }

    protected function withAuthenticator(User $user): string
    {
        $secret = (new Totp)->newSecret();
        $user->forceFill(['two_factor_secret' => Crypt::encryptString($secret), 'two_factor_enabled_at' => now()])->save();

        return $secret;
    }

    protected function totp(string $secret): string
    {
        return (new Totp)->at($secret, intdiv(time(), 30));
    }

    /** The 6-digit code in the last auth email sent to $email. */
    protected function lastCode(string $email): string
    {
        $mail = Mail::sent(SecurityMail::class, fn (SecurityMail $m) => $m->hasTo($email))->last();
        $this->assertNotNull($mail, "No auth email to {$email}");
        preg_match('/^(\d{6}) is your TattooMe code/', $mail->mailSubject, $m);

        return $m[1] ?? '';
    }

    /** @return array{id: string, answer: int} a solved CAPTCHA */
    protected function captcha(): array
    {
        $q = $this->getJson('/spa-api/auth/captcha')->assertOk()->json();
        [$a, $op, $b] = explode(' ', $q['question']);
        $answer = match ($op) {
            '+' => (int) $a + (int) $b,
            '−' => (int) $a - (int) $b,
            default => (int) $a * (int) $b,
        };

        return ['id' => $q['id'], 'answer' => $answer];
    }
}
