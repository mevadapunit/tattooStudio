<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchHit;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Domain\Spa\Enums\PanelRole;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Artist account requests (admin only; a small table, searched in the database). */
final class ArtistRequestsGroup extends IndexedGroup
{
    public function type(): SearchScope
    {
        return SearchScope::Requests;
    }

    public function visible(SearchContext $ctx): bool
    {
        return $ctx->role === PanelRole::Admin;
    }

    protected function label(SearchContext $ctx): string
    {
        return 'Artist requests';
    }

    protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        return DB::table('artist_account_requests')->where(function (Builder $w) use ($term): void {
            $w->where('first_name', 'like', $term->like())->orWhere('last_name', 'like', $term->like())
                ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", [$term->like()])
                ->orWhere('email', 'like', $term->like())->orWhere('username', 'like', $term->like())
                ->orWhere('phone', 'like', '%'.addcslashes($term->digits ?? $term->text, '%_\\').'%');
            if ($term->id !== null) {
                $w->orWhere('id', $term->id);
            }
        })->orderByDesc('id')->limit($take)->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array
    {
        return DB::table('artist_account_requests')->whereIn('id', $ids)->get()->map(function (object $x): SearchHit {
            $name = trim("{$x->first_name} {$x->last_name}");

            return new SearchHit(
                id: (int) $x->id,
                title: $name,
                href: '/admin/artist-requests?q='.rawurlencode($name),
                subtitle: $this->join([$x->email, $x->phone]),
                meta: $this->day($x->created_at),
            );
        })->all();
    }
}
