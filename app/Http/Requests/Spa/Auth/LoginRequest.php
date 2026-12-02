<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Enums\LoginRole;
use App\Domain\Auth\Exceptions\AuthFailure;
use Illuminate\Validation\Rule;

/** POST /login: `identifier` (email or username; `email` still accepted), password, remember, role. */
final class LoginRequest extends SpaFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'role' => ['nullable', Rule::enum(LoginRole::class)],
            'identifier' => ['nullable', 'string', 'max:191'],
            'email' => ['nullable', 'string', 'max:191'],
            'password' => ['required', 'string', 'max:200'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['password.required' => 'Enter your password'];
    }

    protected function passedValidation(): void
    {
        if ($this->identifier() === '') {
            throw AuthFailure::field($this->has('identifier') ? 'identifier' : 'email', 'Enter your email or username');
        }
    }

    public function identifier(): string
    {
        return trim((string) ($this->input('identifier') ?? $this->input('email') ?? ''));
    }

    public function loginRole(): ?LoginRole
    {
        return LoginRole::tryFrom((string) $this->input('role'));
    }
}
