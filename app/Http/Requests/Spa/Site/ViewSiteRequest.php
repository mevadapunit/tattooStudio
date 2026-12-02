<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

/** Reads in Admin › Site pages (counts, links, a page, revisions, header & footer, sections, media). */
final class ViewSiteRequest extends SiteAdminRequest
{
    public function authorize(): bool
    {
        return $this->route('id') !== null ? $this->allows('view', $this->page()) : $this->allows('viewAny');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'kind' => ['nullable', 'in:all,image,video'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'string', 'max:30'],
        ];
    }
}
