<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

use App\Domain\Site\Support\SitePath;
use Closure;

/** POST /spa-api/site/admin/pages { title, path, copyFromId? } */
final class StoreSitePageRequest extends SiteAdminRequest
{
    public function authorize(): bool
    {
        return $this->allows('create');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['path' => SitePath::normalize((string) $this->input('path', ''))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'path' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                $problem = SitePath::problem((string) $value);
                if ($problem !== null) {
                    $fail($problem);
                }
            }],
            'copyFromId' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['title.required' => 'Enter a page name', 'path.required' => 'Enter an address.'];
    }
}
