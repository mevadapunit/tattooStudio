<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

/** POST /admin/mail-settings/test: the settings on screen + where to send the test. */
final class MailTestRequest extends MailSettingsRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules() + ['to' => ['required', 'email', 'max:191']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return parent::messages() + ['to.required' => 'Enter the email address to send the test to.', 'to.email' => 'Enter the email address to send the test to.'];
    }
}
