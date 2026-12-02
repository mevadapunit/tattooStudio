<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Site;

use App\Domain\Site\Support\Iso;
use App\Models\Spa\Site\SitePage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A page in the editor: content, SEO, old addresses that redirect to it, last editor.
 *
 * @mixin SitePage
 */
final class SitePageResource extends JsonResource
{
    public ?string $updatedBy = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'path' => $this->path,
            'title' => $this->title,
            'status' => $this->status,
            'lockedPath' => (bool) $this->locked_path,
            'hero' => $this->hero,
            'blocks' => $this->blocks,
            'fields' => $this->fields,
            'seoTitle' => $this->seo_title,
            'seoDescription' => $this->seo_description,
            'ogImage' => $this->og_image,
            'noindex' => (bool) $this->noindex,
            'updatedById' => $this->updated_by_id,
            'createdAt' => Iso::from($this->created_at),
            'updatedAt' => Iso::from($this->updated_at),
            'redirects' => $this->redirects()->orderByDesc('created_at')->pluck('from_path')->map(fn (string $p): string => "/{$p}")->all(),
            'updatedBy' => $this->updatedBy,
        ];
    }
}
