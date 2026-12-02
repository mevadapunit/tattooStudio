<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People;

use Illuminate\Foundation\Http\FormRequest;

/** PUT …/studio-password { password: string | null } (null removes Studio Admin access). */
final class StudioPasswordRequest extends FormRequest
{
    use TargetsArtist;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['password' => ['present', 'nullable', 'string', 'min:6', 'max:72']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'password.min' => 'Studio Admin password must be at least 6 characters',
            'password.max' => 'At most 72 characters',
        ];
    }

    public function password(): ?string
    {
        $value = $this->validated('password');

        return is_string($value) && $value !== '' ? $value : null;
    }
}
