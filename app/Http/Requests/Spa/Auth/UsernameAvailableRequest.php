<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Support\AuthRules;

final class UsernameAvailableRequest extends SpaFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['username' => AuthRules::username()];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return AuthRules::messages();
    }
}
