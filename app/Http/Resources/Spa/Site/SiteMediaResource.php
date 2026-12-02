<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Site;

use App\Domain\Site\Support\Iso;
use App\Models\Spa\Site\SiteMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SiteMedia */
final class SiteMediaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'kind' => $this->kind,
            'name' => $this->name,
            'width' => $this->width,
            'height' => $this->height,
            'size' => $this->size,
            'createdById' => $this->created_by_id,
            'createdAt' => Iso::from($this->created_at),
        ];
    }
}
