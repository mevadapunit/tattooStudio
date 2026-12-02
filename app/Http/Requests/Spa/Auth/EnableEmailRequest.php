<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

/** POST /auth/2fa/email/enable: the emailed code and the password. */
final class EnableEmailRequest extends TwoFactorRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['code' => ['required', 'regex:/^\d{6}$/'], 'password' => ['required', 'string', 'max:200']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['code.required' => 'Enter the 6-digit code we emailed you', 'code.regex' => 'Enter the 6-digit code we emailed you', 'password.required' => 'Enter your password'];
    }
}
