<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Customer;

final class AvatarRequest extends CustomerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['avatar' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,image/heic,image/heif', 'max:5120']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'avatar.required' => 'Choose an image to upload.',
            'avatar.max' => 'Profile photo must be 5 MB or smaller.',
            'avatar.*' => 'Profile photo must be a JPG, PNG, WEBP or HEIC image.',
        ];
    }
}
