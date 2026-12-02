<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Auth;

use App\Models\Spa\Auth\UserSession;
use App\Models\User;
use Illuminate\Support\Str;

final class SettingsTest extends AuthTestCase
{
    private function signIn(User $user): void
    {
        $this->postJson('/spa-api/login', ['identifier' => $user->email, 'password' => self::PASSWORD])->assertOk();
    }

    public function test_guests_cannot_use_settings(): void
    {
        $this->getJson('/spa-api/auth/sessions')->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $this->postJson('/spa-api/auth/2fa/setup')->assertStatus(401);
    }

    public function test_turning_on_the_authenticator_returns_backup_codes(): void
    {
        $user = $this->account('customer');
        $this->signIn($user);

        $setup = $this->postJson('/spa-api/auth/2fa/setup')->assertOk()->assertJsonStructure(['secret', 'otpauthUri', 'expiresIn'])->json();
        $this->postJson('/spa-api/auth/2fa/enable', ['code' => $this->totp($setup['secret']), 'password' => 'wrong'])
            ->assertStatus(422)->assertJsonPath('error.meta.fields.password', 'Incorrect password');
        $this->postJson('/spa-api/auth/2fa/enable', ['code' => $this->totp($setup['secret']), 'password' => self::PASSWORD])
            ->assertOk()->assertJsonCount(10, 'backupCodes')->assertJsonPath('user.twoFactorEnabled', true);

        $this->getJson('/spa-api/auth/2fa/status')->assertJson(['enabled' => true, 'method' => 'app', 'required' => false, 'backupCodesLeft' => 10]);
    }

    public function test_required_roles_cannot_turn_it_off(): void
    {
        $admin = $this->account('admin');
        $this->signIn($admin);
        $admin->forceFill(['two_factor_enabled_at' => now()])->save();

        $this->postJson('/spa-api/auth/2fa/disable', ['password' => self::PASSWORD, 'code' => '123456'])
            ->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_sessions_list_and_revoke_only_your_own(): void
    {
        $user = $this->account('customer');
        $other = $this->account('customer');
        $this->signIn($user);
        $mine = UserSession::query()->create(['id' => Str::random(32), 'user_id' => $user->id, 'guard' => 'customers', 'session_id' => 'gone-1', 'created_at' => now(), 'last_used_at' => now()]);
        $theirs = UserSession::query()->create(['id' => Str::random(32), 'user_id' => $other->id, 'guard' => 'customers', 'session_id' => 'gone-2', 'created_at' => now(), 'last_used_at' => now()]);

        $this->getJson('/spa-api/auth/sessions')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonFragment(['current' => true]);

        $this->postJson('/spa-api/auth/sessions/revoke', ['ids' => [$theirs->id]])->assertJson(['count' => 0]);
        $this->deleteJson("/spa-api/auth/sessions/{$theirs->id}")->assertOk();
        $this->assertNull($theirs->fresh()->revoked_at);

        $this->postJson('/spa-api/auth/sessions/revoke', ['ids' => [$mine->id]])->assertJson(['count' => 1]);
        $this->assertNotNull($mine->fresh()->revoked_at);
        $this->getJson('/spa-api/me')->assertJsonPath('user.id', $user->id);
    }

    public function test_change_password_checks_the_current_one(): void
    {
        $user = $this->account('customer');
        $this->signIn($user);

        $this->postJson('/spa-api/auth/password/change', ['currentPassword' => 'nope', 'password' => 'Better123', 'confirmPassword' => 'Better123'])
            ->assertStatus(422)->assertJsonPath('errors.currentPassword.0', 'Incorrect password');
        $this->postJson('/spa-api/auth/password/change', ['currentPassword' => self::PASSWORD, 'password' => 'Better123', 'confirmPassword' => 'Better123'])
            ->assertOk();
    }

    public function test_only_admins_manage_mail_settings(): void
    {
        $this->signIn($this->account('customer'));
        $this->getJson('/spa-api/admin/mail-settings')->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_admin_saves_mail_settings_without_exposing_the_password(): void
    {
        $admin = $this->account('admin');
        $this->signIn($admin);

        $this->putJson('/spa-api/admin/mail-settings', ['enabled' => false, 'host' => 'smtp.example.com', 'port' => 587, 'secure' => false, 'user' => 'me', 'password' => 'pw', 'fromAddress' => 'no-reply@example.com', 'fromName' => 'TattooMe'])
            ->assertOk()->assertJson(['ok' => true]);
        $this->getJson('/spa-api/admin/mail-settings')->assertOk()
            ->assertJsonPath('settings.host', 'smtp.example.com')->assertJsonPath('settings.hasPassword', true)->assertJsonMissingPath('settings.password');
    }
}
