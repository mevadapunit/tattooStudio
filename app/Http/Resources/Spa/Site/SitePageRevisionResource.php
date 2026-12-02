<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Site;

use App\Domain\Site\Support\BlockTree;
use App\Domain\Site\Support\Iso;
use App\Models\Spa\Site\SitePageRevision;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An earlier version of a page in the Revisions list. `by` (who saved it) is set by the controller.
 *
 * @mixin SitePageRevision
 */
final class SitePageRevisionResource extends JsonResource
{
    public ?string $by = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $data = is_array($this->data) ? $this->data : [];

        return [
            'id' => $this->id,
            'createdAt' => Iso::from($this->created_at),
            'by' => $this->by,
            'title' => $data['title'] ?? '',
            'path' => $data['path'] ?? '',
            'blockCount' => BlockTree::count($data['blocks'] ?? null),
        ];
    }
}
