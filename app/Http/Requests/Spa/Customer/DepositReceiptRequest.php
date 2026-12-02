<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Customer;

/** Receipt photo upload (≤ 10 MB image). */
final class DepositReceiptRequest extends CustomerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['receipt' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,image/heic,image/heif', 'max:10240']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'receipt.required' => 'Choose a photo',
            'receipt.max' => 'Receipt photo must be 10 MB or smaller.',
            'receipt.*' => 'Receipt photo must be a JPG, PNG, WEBP or HEIC image.',
        ];
    }
}
