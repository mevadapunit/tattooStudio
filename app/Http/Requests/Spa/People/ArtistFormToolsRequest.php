<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People;

use App\Policies\ArtistFormPolicy;
use App\Spa\SpaSession;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Form helpers: options, live availability, referral lookup and AI expiry-date reading
 * (`kind` = bbp | license, multipart `file`). Admin, sales and artists, never the front desk.
 */
final class ArtistFormToolsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = SpaSession::user();

        return $user !== null && app(ArtistFormPolicy::class)->useTools($user)->allowed();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return match ($this->route()?->getActionMethod()) {
            'extractDate' => [
                'kind' => ['required', 'in:bbp,license'],
                'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,pdf', 'max:10240'],
            ],
            'availability' => [
                'email' => ['nullable', 'string', 'max:255'],
                'username' => ['nullable', 'string', 'max:60'],
                'excludeId' => ['nullable', 'integer', 'min:1'],
            ],
            'referralLookup' => ['email' => ['nullable', 'string', 'max:255']],
            default => ['request' => ['nullable', 'integer', 'min:1']],
        };
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.required' => 'Choose a file to read.',
            'file.mimes' => 'Use an image or a PDF.',
            'file.max' => 'The file is too large. The limit is 10 MB.',
        ];
    }
}
