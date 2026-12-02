<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Customer;

/** Find an artist: artist mode (q, city, state, style, ZIP + miles) or image mode (style, subject, placement, ZIP + miles). */
final class ArtistSearchRequest extends CustomerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:60'],
            'style' => ['nullable', 'integer', 'min:1'],
            'subject' => ['nullable', 'integer', 'min:1'],
            'placement' => ['nullable', 'integer', 'min:1'],
            'zip' => ['nullable', 'regex:/^\d{5}$/'],
            'miles' => ['nullable', 'in:25,50,75,100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:48'],
            'sort' => ['nullable', 'string', 'max:30'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['zip.regex' => 'Enter a 5-digit ZIP code'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect($this->query())->map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v)->all());
    }

    /** @return array<string, mixed> */
    public function filters(): array
    {
        return $this->validated();
    }
}
