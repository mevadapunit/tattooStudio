<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

use App\Domain\Site\Enums\SitePageStatus;
use Illuminate\Validation\Rule;

/** POST /spa-api/site/admin/pages/{id}/status { status } */
final class UpdateSitePageStatusRequest extends SiteAdminRequest
{
    public function authorize(): bool
    {
        return $this->allows('update', $this->page());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(SitePageStatus::class)]];
    }

    public function status(): SitePageStatus
    {
        return SitePageStatus::from((string) $this->validated('status'));
    }
}
