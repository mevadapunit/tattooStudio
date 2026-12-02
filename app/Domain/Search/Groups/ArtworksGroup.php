<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchHit;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Models\Spa\Search\SearchableArtwork;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Artworks by title or id (not for the front desk); opens the artworks list filtered by the title. */
final class ArtworksGroup extends ScopedRecordGroup
{
    public function type(): SearchScope
    {
        return SearchScope::Artworks;
    }

    public function visible(SearchContext $ctx): bool
    {
        return $ctx->isPanel() && ! $ctx->studioAdmin;
    }

    protected function label(SearchContext $ctx): string
    {
        return 'Artworks';
    }

    protected function indexModel(): string
    {
        return SearchableArtwork::class;
    }

    protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        $q = DB::table('artworks as w')->where(function (Builder $w) use ($term): void {
            $w->where('w.title', 'like', $term->like());
            if ($term->id !== null) {
                $w->orWhere('w.id', $term->id);
            }
        });

        return $this->scoped($q, 'w.user_id', $ctx)->orderByDesc('w.id')->limit($take)->pluck('w.id')->map(fn ($id): int => (int) $id)->all();
    }

    protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array
    {
        $q = DB::table('artworks as w')->leftJoin('users as ar', 'ar.id', '=', 'w.user_id')->whereIn('w.id', $ids);

        return $this->scoped($q, 'w.user_id', $ctx)->get(['w.id', 'w.title', 'w.image', 'w.created_at', 'ar.name as artist'])
            ->map(fn (object $a): SearchHit => new SearchHit(
                id: (int) $a->id,
                title: $a->title ?: "Artwork #{$a->id}",
                href: "{$ctx->panel()}/artworks?q=".rawurlencode((string) $a->title),
                subtitle: $this->join([$ctx->multiArtist() ? $a->artist : null, $this->day($a->created_at)]),
                hasAvatar: true,
                avatarUrl: $a->image ? asset('storage/ArtworkImage/'.$a->image) : null,
            ))->all();
    }
}
