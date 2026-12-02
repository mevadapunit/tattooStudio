<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Domain\Search\Queries\UserMatch;
use App\Domain\Search\Services\SearchIndex;
use App\Domain\Search\Services\UserHits;
use App\Domain\Spa\Enums\PanelRole;
use App\Models\Spa\Search\SearchableUser;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Artists: every artist for admin (shop name too), "My artists" for sales. */
final class ArtistsGroup extends IndexedGroup
{
    public function __construct(SearchIndex $index, private readonly UserMatch $match, private readonly UserHits $hits)
    {
        parent::__construct($index);
    }

    public function type(): SearchScope
    {
        return SearchScope::Artists;
    }

    public function visible(SearchContext $ctx): bool
    {
        return in_array($ctx->role, [PanelRole::Admin, PanelRole::Sales], true);
    }

    protected function label(SearchContext $ctx): string
    {
        return $ctx->role === PanelRole::Sales ? 'My artists' : 'Artists';
    }

    protected function indexModel(): string
    {
        return SearchableUser::class;
    }

    protected function indexFilter(SearchContext $ctx): string
    {
        return $ctx->role === PanelRole::Sales ? "type = artist AND created_by = {$ctx->userId}" : 'type = artist';
    }

    protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        $q = DB::table('users')->where('users.type', 'artist')
            ->when($ctx->role === PanelRole::Sales, fn (Builder $q) => $q->where('users.created_by', $ctx->userId))
            ->where(function (Builder $w) use ($term, $ctx): void {
                $this->match->apply($w, $term);
                if ($ctx->role === PanelRole::Admin) {
                    $w->orWhereIn('users.id', fn (Builder $s) => $s->select('artist_id')->from('artist_data')->where('shop_name', 'like', $term->like()));
                }
            });

        return $q->orderByDesc('users.id')->limit($take)->pluck('users.id')->map(fn ($id): int => (int) $id)->all();
    }

    protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array
    {
        $base = $ctx->role === PanelRole::Sales ? '/studio/artists' : '/admin/artists';

        return DB::table('users')->where('type', 'artist')->whereIn('id', $ids)
            ->when($ctx->role === PanelRole::Sales, fn (Builder $q) => $q->where('created_by', $ctx->userId))->get()
            ->map(fn (object $u) => $this->hits->hit($u, "{$base}/{$u->id}", $term))->all();
    }
}
