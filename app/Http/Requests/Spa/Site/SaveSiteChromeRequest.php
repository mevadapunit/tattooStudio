<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

/**
 * PUT /spa-api/site/admin/chrome { chrome, baseUpdatedAt? }. The settings themselves are validated by
 * SiteChromeValidator (defaults filled in, errors keyed chrome.header.menu.0.label…).
 */
final class SaveSiteChromeRequest extends SiteAdminRequest
{
    public function authorize(): bool
    {
        return $this->allows('manageSite');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'chrome' => ['required', 'array'],
            'chrome.header' => ['present', 'array'],
            'chrome.topBar' => ['present', 'array'],
            'chrome.footer' => ['present', 'array'],
            'baseUpdatedAt' => ['nullable', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['chrome.*' => 'Invalid header & footer settings.'];
    }
}
