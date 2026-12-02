<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Auth;

use App\Domain\Auth\Services\PasswordInvites;
use App\Models\Spa\Auth\PasswordInvite;

final class PasswordInviteTest extends AuthTestCase
{
    public function test_an_invite_sets_the_password_once(): void
    {
        $user = $this->account('sales');
        $token = basename(app(PasswordInvites::class)->link($user->email));

        $this->getJson("/spa-api/auth/invites/{$token}")->assertOk()->assertJson(['email' => $user->email, 'role' => 'SALES']);
        $this->postJson("/spa-api/auth/invites/{$token}", ['password' => 'short', 'confirmPassword' => 'short'])
            ->assertStatus(422)->assertJsonPath('errors.password.0', 'At least 8 characters');
        $this->postJson("/spa-api/auth/invites/{$token}", ['password' => 'Brand1234', 'confirmPassword' => 'Brand1234'])
            ->assertOk()->assertJson(['loginUrl' => '/login?role=sales', 'email' => $user->email]);

        $this->getJson("/spa-api/auth/invites/{$token}")->assertStatus(404)->assertJsonPath('error.code', 'NOT_FOUND');
        $this->postJson('/spa-api/login', ['identifier' => $user->email, 'password' => 'Brand1234'])->assertOk();
    }

    public function test_expired_and_replaced_links_are_refused(): void
    {
        $user = $this->account('customer');
        $invites = app(PasswordInvites::class);
        $old = basename($invites->link($user->email));
        $new = basename($invites->link($user->email));
        $this->getJson("/spa-api/auth/invites/{$old}")->assertStatus(404);

        PasswordInvite::query()->update(['expires_at' => now()->subDay()]);
        $this->getJson("/spa-api/auth/invites/{$new}")->assertStatus(410)->assertJsonPath('error.code', 'OTP_EXPIRED');
    }
}
