<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

/** POST /reset-password: the older emailed-link reset (/reset-password?code=…). */
final class LegacyResetPasswordRequest extends SpaFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:100'], 'password' => ['required', 'string', 'min:8', 'max:191', 'confirmed']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['password.min' => 'Password must be at least 8 characters.', 'password.confirmed' => 'Password confirmation does not match.'];
    }
}
