<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

use App\Domain\Site\DTOs\PageInput;
use App\Domain\Site\Enums\SitePageStatus;
use App\Http\Requests\Spa\Site\Rules\ListOfBlocks;

/** PUT /spa-api/site/admin/pages/{id}: the editor's draft (sitePageSaveSchema in tattoome-next). */
final class UpdateSitePageRequest extends SiteAdminRequest
{
    private const OPTIONAL = ['path', 'hero', 'blocks', 'fields', 'seoTitle', 'seoDescription', 'ogImage', 'noindex', 'status'];

    public function authorize(): bool
    {
        return $this->allows('update', $this->page());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'path' => ['sometimes', 'nullable', 'string', 'max:200'],
            'hero' => ['sometimes', 'nullable', 'array'],
            'hero.title' => ['nullable', 'string', 'max:300'],
            'hero.intro' => ['nullable', 'string', 'max:5000'],
            'blocks' => ['sometimes', 'nullable', 'array', 'max:2000', new ListOfBlocks],
            'fields' => ['sometimes', 'nullable', 'array'],
            'fields.*' => ['nullable', 'string', 'max:50000'],
            'seoTitle' => ['sometimes', 'nullable', 'string', 'max:200'],
            'seoDescription' => ['sometimes', 'nullable', 'string', 'max:500'],
            'ogImage' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'noindex' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'nullable', 'in:PUBLISHED,HIDDEN'],
            'baseUpdatedAt' => ['sometimes', 'nullable', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['title.required' => 'Enter a page name'];
    }

    public function toInput(): PageInput
    {
        $v = $this->validated();
        $status = $v['status'] ?? null;

        return new PageInput(
            title: trim((string) $v['title']),
            path: isset($v['path']) ? (string) $v['path'] : null,
            hero: $v['hero'] ?? null,
            blocks: $v['blocks'] ?? null,
            fields: isset($v['fields']) ? array_map(fn (mixed $x): string => (string) $x, $v['fields']) : null,
            seoTitle: $v['seoTitle'] ?? null,
            seoDescription: $v['seoDescription'] ?? null,
            ogImage: $v['ogImage'] ?? null,
            noindex: array_key_exists('noindex', $v) ? (bool) $v['noindex'] : null,
            status: is_string($status) ? SitePageStatus::from($status) : null,
            baseUpdatedAt: $v['baseUpdatedAt'] ?? null,
            has: array_values(array_filter(self::OPTIONAL, fn (string $k): bool => $this->has($k))),
        );
    }
}
