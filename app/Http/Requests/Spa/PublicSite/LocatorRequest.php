<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\PublicSite;

use Illuminate\Foundation\Http\FormRequest;

/** GET /spa-api/public/locator?zip=&miles=&lat=&lng= (zip_code / distance accepted too). */
final class LocatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $zip = trim((string) ($this->query('zip') ?: $this->query('zip_code')));
        $this->merge([
            'zip' => $zip === '' ? null : $zip,
            'miles' => preg_replace('/\D/', '', (string) ($this->query('miles') ?: $this->query('distance'))) ?: null,
            'lat' => $this->query('lat') === '' ? null : $this->query('lat'),
            'lng' => $this->query('lng') === '' ? null : $this->query('lng'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'zip' => ['nullable', 'regex:/^\d{5}$/'],
            'miles' => ['nullable', 'in:25,50,75,100'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['zip.regex' => 'Enter a 5-digit ZIP code'];
    }
}
