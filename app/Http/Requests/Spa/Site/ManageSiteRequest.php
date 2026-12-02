<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

/** Header & footer reset, saved-section delete: admin action without a body. */
final class ManageSiteRequest extends SiteAdminRequest
{
    public function authorize(): bool
    {
        return $this->allows('manageSite');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
