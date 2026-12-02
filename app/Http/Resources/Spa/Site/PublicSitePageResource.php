<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Site;

use App\Domain\Site\Enums\SitePageKind;
use App\Domain\Site\Support\Iso;
use App\Models\Spa\Site\SitePage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A published page as the website reads it (content pages: blocks; app pages: page texts).
 *
 * @mixin SitePage
 */
final class PublicSitePageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'kind' => $this->kind,
            'path' => $this->path,
            'title' => $this->title,
            'hero' => $this->hero,
            'blocks' => $this->kind === SitePageKind::Content->value ? $this->blocks : null,
            'fields' => $this->kind === SitePageKind::App->value ? $this->fields : null,
            'seoTitle' => $this->seo_title,
            'seoDescription' => $this->seo_description,
            'ogImage' => $this->og_image,
            'noindex' => (bool) $this->noindex,
            'updatedAt' => Iso::from($this->updated_at),
        ];
    }
}
