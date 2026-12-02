<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Auth;

final class LoginTest extends AuthTestCase
{
    public function test_signs_in_with_username_and_keeps_the_me_shape(): void
    {
        $user = $this->account('customer');

        $this->postJson('/spa-api/login', ['identifier' => $user->username, 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', 'CUSTOMER')
            ->assertJsonPath('user.twoFactorEnabled', false);

        $this->getJson('/spa-api/me')->assertJsonPath('user.email', $user->email);
        $this->assertDatabaseHas('user_sessions', ['user_id' => $user->id, 'revoked_at' => null]);
    }

    public function test_the_older_email_field_and_role_still_work(): void
    {
        $user = $this->account('artist');

        $this->postJson('/spa-api/login', ['email' => $user->email, 'password' => self::PASSWORD, 'role' => 'artist'])
            ->assertOk()->assertJsonPath('user.role', 'ARTIST');
    }

    public function test_validation_asks_for_the_identifier(): void
    {
        $this->postJson('/spa-api/login', ['identifier' => '', 'password' => 'x'])
            ->assertStatus(422)->assertJsonPath('errors.identifier.0', 'Enter your email or username');
    }

    public function test_five_wrong_passwords_lock_the_account(): void
    {
        $user = $this->account('customer');

        $this->postJson('/spa-api/login', ['identifier' => $user->email, 'password' => 'wrong'])
            ->assertStatus(422)->assertJsonPath('error.message', 'Incorrect email/username or password. 4 attempts left.');
        foreach (range(1, 3) as $_) {
            $this->postJson('/spa-api/login', ['identifier' => $user->email, 'password' => 'wrong']);
        }
        $this->postJson('/spa-api/login', ['identifier' => $user->email, 'password' => 'wrong'])
            ->assertStatus(423)->assertJsonPath('error.code', 'ACCOUNT_LOCKED')->assertJsonPath('error.meta.retryAfter', 900);
        $this->postJson('/spa-api/login', ['identifier' => $user->email, 'password' => self::PASSWORD])
            ->assertStatus(423);
    }

    public function test_two_step_accounts_get_a_challenge_then_sign_in_with_the_app_code(): void
    {
        $user = $this->account('artist');
        $secret = $this->withAuthenticator($user);

        $challenge = $this->postJson('/spa-api/login', ['identifier' => $user->email, 'password' => self::PASSWORD, 'remember' => true])
            ->assertOk()->assertJsonPath('twoFactorRequired', true)->assertJsonPath('methods.app', true)->json('challenge');
        $this->getJson('/spa-api/me')->assertJsonPath('user', null);

        $this->postJson('/spa-api/auth/login/2fa', ['challenge' => $challenge, 'code' => '000000'])
            ->assertStatus(422)->assertJsonPath('error.code', 'OTP_INVALID');
        $this->postJson('/spa-api/auth/login/2fa', ['challenge' => $challenge, 'code' => $this->totp($secret)])
            ->assertOk()->assertJsonPath('user.id', $user->id)->assertCookie('tm_td_'.substr(hash('sha256', "trusted:{$user->id}"), 0, 16));
        $this->assertDatabaseHas('trusted_devices', ['user_id' => $user->id]);
    }

    public function test_an_emailed_code_finishes_the_second_step(): void
    {
        $user = $this->account('customer');
        $user->forceFill(['two_factor_enabled_at' => now()])->save();

        $challenge = $this->postJson('/spa-api/login', ['identifier' => $user->email, 'password' => self::PASSWORD])
            ->assertJsonPath('methods.app', false)->json('challenge');
        $this->postJson('/spa-api/auth/login/2fa/email', ['challenge' => $challenge])->assertOk()->assertJsonPath('resendIn', 60);
        $this->postJson('/spa-api/auth/login/2fa/email', ['challenge' => $challenge])->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED');

        $this->postJson('/spa-api/auth/login/2fa', ['challenge' => $challenge, 'code' => $this->lastCode($user->email)])
            ->assertOk()->assertJsonPath('user.id', $user->id);
    }

    public function test_unverified_sign_ups_are_sent_to_verify_their_email(): void
    {
        $user = $this->account('customer', ['email_verification_pending' => true]);

        $this->postJson('/spa-api/login', ['identifier' => $user->email, 'password' => self::PASSWORD])
            ->assertStatus(403)->assertJsonPath('error.code', 'EMAIL_NOT_VERIFIED')->assertJsonPath('error.meta.email', $user->email);
    }

    public function test_admins_without_two_step_must_set_it_up(): void
    {
        $admin = $this->account('admin');

        $this->postJson('/spa-api/login', ['identifier' => $admin->email, 'password' => self::PASSWORD, 'role' => 'admin'])
            ->assertOk()->assertJsonPath('user.twoFactorRequired', true)->assertJsonPath('user.twoFactorSetupRequired', true);
    }

    public function test_logout_ends_the_tracked_session(): void
    {
        $user = $this->account('customer');
        $this->postJson('/spa-api/login', ['identifier' => $user->email, 'password' => self::PASSWORD]);

        $this->postJson('/spa-api/logout')->assertOk()->assertJson(['ok' => true]);
        $this->assertDatabaseMissing('user_sessions', ['user_id' => $user->id, 'revoked_at' => null]);
    }
}
