<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Support\AuthRules;
use App\Models\User;
use App\Policies\AccountSecurityPolicy;

/** POST /auth/password/change. */
final class ChangePasswordRequest extends SpaFormRequest
{
    public function authorize(): bool
    {
        return $this->decide(fn (User $user) => app(AccountSecurityPolicy::class)->changePassword($user));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'currentPassword' => ['required', 'string', 'max:200'],
            'password' => AuthRules::password(),
            'confirmPassword' => ['required', 'string', 'max:200', 'same:password'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['currentPassword.required' => 'Enter your current password', 'confirmPassword.required' => 'Passwords do not match'] + AuthRules::messages();
    }
}
