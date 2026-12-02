<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

/** DELETE /spa-api/site/admin/pages/{id}/redirects { fromPath } */
final class DeleteRedirectRequest extends SiteAdminRequest
{
    public function authorize(): bool
    {
        return $this->allows('update', $this->page());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['fromPath' => ['required', 'string', 'max:200']];
    }
}
