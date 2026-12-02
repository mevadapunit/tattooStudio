<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

/** Turn off / new backup codes: password + an app, emailed or backup code. */
final class ConfirmTwoFactorRequest extends TwoFactorRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['password' => ['required', 'string', 'max:200'], 'code' => ['required', 'string', 'max:32']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['password.required' => 'Enter your password', 'code.required' => 'Enter the code'];
    }
}
