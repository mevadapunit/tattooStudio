<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

/** POST /sales/{id}/avatar (multipart `file`). */
final class SalesAvatarRequest extends SalesAccessRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:10240']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['file.required' => 'Choose a photo', 'file.image' => 'Upload a JPG, PNG or WebP image', 'file.mimes' => 'Upload a JPG, PNG or WebP image', 'file.max' => 'The photo must be 10 MB or smaller'];
    }
}
