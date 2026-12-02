<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

use App\Domain\People\Support\StaffPassword;

/** PUT /artists/{id}/password (legacy rules: upper, lower, number and a special character, confirmed). */
final class ArtistPasswordRequest extends ArtistAccessRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', StaffPassword::rule(special: true)],
            'confirmPassword' => ['required', 'string', 'max:200', 'same:password'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'password.required' => 'At least 8 characters',
            'confirmPassword.required' => 'Please re-enter the password',
            'confirmPassword.same' => 'Password confirmation does not match',
        ];
    }
}
