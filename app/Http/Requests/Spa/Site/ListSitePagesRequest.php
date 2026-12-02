<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

/** GET /spa-api/site/admin/pages?q=&kind=all|CONTENT|APP&status=all|PUBLISHED|HIDDEN&page=&pageSize=&sort= */
final class ListSitePagesRequest extends SiteAdminRequest
{
    public function authorize(): bool
    {
        return $this->allows('viewAny');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'kind' => ['nullable', 'in:all,CONTENT,APP'],
            'status' => ['nullable', 'in:all,PUBLISHED,HIDDEN'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'string', 'max:30'],
        ];
    }
}
