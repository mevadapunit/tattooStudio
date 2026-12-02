<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

/** POST /spa-api/site/admin/media (multipart `file`, 100 MB at most; types checked by SiteMediaStore). */
final class UploadSiteMediaRequest extends SiteAdminRequest
{
    public function authorize(): bool
    {
        return $this->allows('manageSite');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'max:102400']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['file.required' => 'Choose a file', 'file.max' => 'Files must be less than 100 MB.'];
    }
}
