<?php

declare(strict_types=1);

namespace App\Models\Spa\Search;

use App\Models\Artwork;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Scout\Searchable;

/** Artworks in the global search index (title; scoped by the artist who owns them). */
final class SearchableArtwork extends Artwork
{
    use Searchable;

    protected $table = 'artworks';

    public function searchableAs(): string
    {
        return config('scout.prefix').'spa_artworks';
    }

    /** @param Builder<SearchableArtwork> $query */
    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query;
    }

    /** @return array<string, mixed> */
    public function toSearchableArray(): array
    {
        return [
            'id' => (int) $this->id,
            'ref' => (string) $this->id,
            'title' => (string) $this->title,
            'artist_id' => (int) $this->user_id,
            'created_at' => $this->created_at?->getTimestamp(),
        ];
    }
}
