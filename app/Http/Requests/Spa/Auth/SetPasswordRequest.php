<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Support\AuthRules;

/** POST /auth/invites/{token}: the new password (setPasswordSchema). */
final class SetPasswordRequest extends SpaFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['password' => AuthRules::password(), 'confirmPassword' => ['required', 'string', 'max:200', 'same:password']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['confirmPassword.required' => 'Please re-enter the password', 'confirmPassword.same' => 'Passwords do not match'];
    }
}
