<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

/** POST /auth/2fa/enable: code from the new app, password, and (when moving apps) a current code. */
final class EnableAppRequest extends TwoFactorRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['code' => ['required', 'regex:/^\d{6}$/'], 'password' => ['required', 'string', 'max:200'], 'currentCode' => ['nullable', 'string', 'max:32']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['code.required' => 'Enter the 6-digit code from your app', 'code.regex' => 'Enter the 6-digit code from your app', 'password.required' => 'Enter your password'];
    }
}
