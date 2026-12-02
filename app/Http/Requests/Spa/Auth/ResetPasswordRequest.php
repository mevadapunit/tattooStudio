<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Support\AuthRules;

/** POST /auth/password/reset (email, emailed code, new password). */
final class ResetPasswordRequest extends SpaFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->normaliseEmail('email');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => AuthRules::email(),
            'code' => ['required', 'regex:/^\d{6}$/'],
            'password' => AuthRules::password(),
            'confirmPassword' => ['required', 'string', 'max:200', 'same:password'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['confirmPassword.required' => 'Passwords do not match'] + AuthRules::messages();
    }
}
