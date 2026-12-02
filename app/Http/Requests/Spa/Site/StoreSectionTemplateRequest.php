<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

/** POST /spa-api/site/admin/templates { name, block } */
final class StoreSectionTemplateRequest extends SiteAdminRequest
{
    public function authorize(): bool
    {
        return $this->allows('manageSite');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $this->input('name', ''))))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'block' => ['required', 'array'],
            'block.t' => ['required', 'string', 'max:20'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['name.required' => 'Enter a name'];
    }
}
