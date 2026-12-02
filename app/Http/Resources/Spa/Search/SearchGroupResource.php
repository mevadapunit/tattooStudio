<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Search;

use App\Domain\Search\DTOs\SearchGroup;
use App\Domain\Search\DTOs\SearchHit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property SearchGroup $resource */
final class SearchGroupResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'type' => $this->resource->type->value,
            'label' => $this->resource->label,
            'items' => array_map(fn (SearchHit $h): array => $this->hit($h), $this->resource->items),
        ];
    }

    /** @return array<string, mixed> */
    private function hit(SearchHit $h): array
    {
        $out = array_filter([
            'id' => $h->id,
            'title' => $h->title,
            'subtitle' => $h->subtitle,
            'href' => $h->href,
            'status' => $h->status,
            'meta' => $h->meta,
            'matched' => $h->matched,
        ], fn ($v) => $v !== null);
        // avatarUrl present (even null) tells the palette to draw an avatar instead of an icon.
        if ($h->hasAvatar) {
            $out['avatarUrl'] = $h->avatarUrl;
        }

        return $out;
    }
}
