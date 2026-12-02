<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

final class BillImageRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'mimes:jpeg,jpg,png,webp,gif,heic', 'max:10240']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['file.required' => 'Choose an image', 'file.mimes' => 'Upload a JPG, PNG, WebP, GIF or HEIC image.', 'file.max' => 'Max 10 MB'];
    }
}
