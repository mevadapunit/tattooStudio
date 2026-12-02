<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

/** DELETE /spa-api/site/admin/pages/{id} */
final class DeleteSitePageRequest extends SiteAdminRequest
{
    public function authorize(): bool
    {
        return $this->allows('delete', $this->page());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
