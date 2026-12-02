<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Site;

use App\Domain\Site\Support\BlockTree;
use App\Domain\Site\Support\Iso;
use App\Models\Spa\Site\SitePage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of Admin › Site pages. `updatedBy` (editor's name) is set by the controller.
 *
 * @mixin SitePage
 */
final class SitePageListResource extends JsonResource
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
            'seoTitle' => $this->seo_title,
            'seoDescription' => $this->seo_description,
            'noindex' => (bool) $this->noindex,
            'blockCount' => BlockTree::count($this->blocks),
            'updatedAt' => Iso::from($this->updated_at),
            'createdAt' => Iso::from($this->created_at),
            'updatedBy' => $this->updatedBy,
        ];
    }
}
