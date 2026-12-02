<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

use App\Domain\Billing\DTOs\FeatureData;

/** POST /billing/admin/features and PUT /billing/admin/features/{id}. */
final class SaveFeatureRequest extends AdminCatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'section' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'sortOrder' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'sectionOrder' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'isActive' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'section.required' => 'Choose a section',
            'name.required' => 'Enter a feature name',
            'name.max' => 'At most 255 characters',
            'note.max' => 'At most 500 characters',
            'sortOrder.min' => 'Must be 0 or more',
            'sectionOrder.min' => 'Must be 0 or more',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['section' => trim((string) $this->input('section', '')), 'name' => trim((string) $this->input('name', ''))]);
    }

    public function data(): FeatureData
    {
        return new FeatureData(
            (string) $this->input('section'),
            (string) $this->input('name'),
            $this->text('note'),
            (int) $this->input('sortOrder', 0),
            (int) $this->input('sectionOrder', 0),
            $this->has('isActive') ? $this->boolean('isActive') : null,
        );
    }
}
