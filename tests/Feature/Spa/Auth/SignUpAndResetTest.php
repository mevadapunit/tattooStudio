<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SignUpAndResetTest extends AuthTestCase
{
    /** @return array<string, mixed> */
    private function signUp(array $overrides = []): array
    {
        $lead = DB::table('lead_source')->insertGetId(['lead_source_name' => 'Instagram']);
        $c = $this->captcha();

        return $overrides + [
            'firstName' => 'Rita', 'lastName' => 'Ink', 'username' => 'rita.ink', 'email' => 'Rita@Example.com',
            'phone' => '(555) 123-4567', 'state' => 'California', 'zipcode' => '90210', 'dob' => '1990-01-01', 'sex' => 'FEMALE',
            'leadSourceId' => $lead, 'password' => 'Secret123', 'confirmPassword' => 'Secret123', 'acceptTerms' => true,
            'captchaId' => $c['id'], 'captchaAnswer' => (string) $c['answer'],
        ];
    }

    public function test_register_then_verify_email_signs_the_customer_in(): void
    {
        $this->postJson('/spa-api/auth/register', $this->signUp())
            ->assertOk()->assertJson(['email' => 'rita@example.com', 'resendIn' => 60]);
        $this->assertDatabaseHas('users', ['email' => 'rita@example.com', 'type' => 'customer', 'email_verification_pending' => 1]);

        $this->postJson('/spa-api/auth/otp/verify-email', ['email' => 'rita@example.com', 'code' => '000000'])
            ->assertStatus(422)->assertJsonPath('error.code', 'OTP_INVALID');
        $this->postJson('/spa-api/auth/otp/verify-email', ['email' => 'rita@example.com', 'code' => $this->lastCode('rita@example.com')])
            ->assertOk()->assertJsonPath('user.role', 'CUSTOMER')->assertJsonPath('user.emailVerified', true);
    }

    public function test_register_validates_like_the_reference(): void
    {
        $this->postJson('/spa-api/auth/register', $this->signUp(['password' => 'short', 'confirmPassword' => 'other', 'acceptTerms' => false]))
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'At least 8 characters')
            ->assertJsonPath('errors.confirmPassword.0', 'Passwords do not match')
            ->assertJsonPath('errors.acceptTerms.0', 'Please accept the terms to continue');
    }

    public function test_a_wrong_captcha_answer_is_refused(): void
    {
        $data = $this->signUp();
        $data['captchaAnswer'] = (string) (((int) $data['captchaAnswer'] + 1) % 100);

        $this->postJson('/spa-api/auth/register', $data)->assertStatus(422)->assertJsonPath('errors.captchaAnswer.0', 'Wrong answer — please try the new question.');
    }

    public function test_forgot_and_reset_password_by_emailed_code(): void
    {
        $user = $this->account('artist');
        $c = $this->captcha();

        $this->postJson('/spa-api/auth/password/forgot', ['email' => $user->email, 'captchaId' => $c['id'], 'captchaAnswer' => (string) $c['answer']])
            ->assertOk()->assertJson(['sent' => true, 'resendIn' => 60]);
        $this->postJson('/spa-api/auth/password/reset', ['email' => $user->email, 'code' => $this->lastCode($user->email), 'password' => 'NewPass123', 'confirmPassword' => 'NewPass123'])
            ->assertOk();

        $this->postJson('/spa-api/login', ['identifier' => $user->email, 'password' => 'NewPass123'])->assertOk();
    }

    public function test_unknown_emails_get_the_same_forgot_answer(): void
    {
        $c = $this->captcha();
        $this->postJson('/spa-api/auth/password/forgot', ['email' => 'nobody@example.com', 'captchaId' => $c['id'], 'captchaAnswer' => (string) $c['answer']])
            ->assertOk()->assertJson(['sent' => true]);
    }

    public function test_join_as_artist_saves_the_request(): void
    {
        $c = $this->captcha();
        $this->postJson('/spa-api/auth/artist-request', [
            'firstName' => 'Ari', 'lastName' => 'Needle', 'username' => 'ari.needle', 'email' => 'ari@example.com', 'phone' => '555 123 4567',
            'instagram' => '@ari', 'acceptTerms' => true, 'captchaId' => $c['id'], 'captchaAnswer' => (string) $c['answer'],
        ])->assertOk();
        $this->assertDatabaseHas('artist_account_requests', ['email' => 'ari@example.com', 'username' => 'ari.needle']);
    }

    public function test_the_honeypot_answers_ok_without_saving(): void
    {
        $this->postJson('/spa-api/auth/artist-request', ['website' => 'spam.example'])->assertOk();
        $this->assertSame(0, DB::table('artist_account_requests')->count());
        $this->assertSame(0, User::query()->count());
    }
}
