<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

use App\Http\Requests\Spa\Site\Rules\ListOfBlocks;

/** POST /spa-api/site/admin/chrome/footer-page { blocks } */
final class CreateFooterPageRequest extends SiteAdminRequest
{
    public function authorize(): bool
    {
        return $this->allows('manageSite');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['blocks' => ['present', 'array', 'max:500', new ListOfBlocks], 'blocks.*' => ['array']];
    }
}
