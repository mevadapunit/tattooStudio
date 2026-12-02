<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\PublicSite;

use Illuminate\Foundation\Http\FormRequest;

/** POST /spa-api/public/ai-artwork/analyze (multipart `image`): legacy `image|mimes:jpeg,png,jpg,webp|max:10240`. */
final class AnalyzeTattooRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['image' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:10240']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'image.required' => 'Please select an image to analyze',
            'image.file' => 'Please select an image to analyze',
            'image.mimetypes' => 'Please upload an image file (JPEG, PNG, WEBP)',
            'image.max' => 'The image may not be greater than 10MB.',
        ];
    }
}
