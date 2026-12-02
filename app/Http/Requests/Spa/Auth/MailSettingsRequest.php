<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Models\User;
use App\Policies\MailSettingPolicy;

/** PUT /admin/mail-settings (and the test send, which adds `to`). */
class MailSettingsRequest extends SpaFormRequest
{
    public function authorize(): bool
    {
        return $this->decide(fn (User $user) => app(MailSettingPolicy::class)->manage($user));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'enabled' => ['boolean'],
            'host' => ['required_if:enabled,true', 'nullable', 'string', 'max:191'],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'secure' => ['boolean'],
            'user' => ['nullable', 'string', 'max:191'],
            'password' => ['nullable', 'string', 'max:500'],
            'fromAddress' => ['required', 'email', 'max:191'],
            'fromName' => ['required', 'string', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'host.required_if' => 'Enter the SMTP server',
            'port.required' => 'Enter a port',
            'port.integer' => 'Enter a port between 1 and 65535',
            'port.min' => 'Enter a port between 1 and 65535',
            'port.max' => 'Enter a port between 1 and 65535',
            'fromAddress.required' => 'Enter the sender email',
            'fromAddress.email' => 'Enter a valid email address',
            'fromName.required' => 'Enter the sender name',
        ];
    }
}
