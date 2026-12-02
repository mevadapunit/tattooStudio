<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Support\AuthRules;

/** POST /auth/artist-request (/join-as-artist; artistRequestSchema + CAPTCHA, `website` is the honeypot). */
final class ArtistRequestRequest extends SpaFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->normaliseEmail('email', 'referredEmail');
        if ($this->input('referredEmail') === '') {
            $this->merge(['referredEmail' => null]);
        }
    }

    public function isBot(): bool
    {
        return trim((string) $this->input('website')) !== '';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isBot()) {
            return [];
        }

        return [
            'firstName' => ['required', 'string', 'max:50'],
            'lastName' => ['required', 'string', 'max:50'],
            'username' => [...AuthRules::username(), 'unique:artist_account_requests,username'],
            'email' => [...AuthRules::email(), 'unique:artist_account_requests,email'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[\d\s().-]{10,20}$/'],
            'instagram' => ['required', 'string', 'max:255'],
            'shopAddress' => ['nullable', 'string', 'max:500'],
            'referredBy' => ['nullable', 'string', 'max:100'],
            'referredEmail' => ['nullable', 'email', 'max:191'],
            'acceptTerms' => ['accepted'],
            'captchaId' => ['required', 'string'],
            'captchaAnswer' => ['required'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return AuthRules::messages() + [
            'username.unique' => 'This username already has a pending request',
            'email.unique' => 'A request with this email already exists',
            'phone.required' => 'Enter a valid phone number',
            'phone.regex' => 'Enter a valid phone number',
            'instagram.required' => 'Enter your Instagram',
            'referredEmail.email' => 'Enter a valid email address',
        ];
    }
}
