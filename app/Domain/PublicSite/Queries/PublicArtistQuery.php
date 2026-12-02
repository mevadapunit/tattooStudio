<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Queries;

use App\Domain\PublicSite\Support\ArtistSlug;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Artists the public may see (active artist accounts not on hold), found by username (case-insensitive, so old
 * links keep working) or by the clean slug of /a/{slug} ("tammy-green" for "Tammy Green").
 */
final class PublicArtistQuery
{
    /** @return Builder<User> */
    public function visible(): Builder
    {
        return User::query()->where('type', 'artist')->where('account_hold', 0);
    }

    public function find(string $usernameOrSlug): ?User
    {
        $value = trim($usernameOrSlug);
        if ($value === '' || mb_strlen($value) > 100) {
            return null;
        }
        $exact = $this->visible()->with(['artistData', 'timeData'])->where('username', $value)->first();
        if ($exact) {
            return $exact;
        }
        $slug = ArtistSlug::of($value);
        if ($slug === '') {
            return null;
        }
        // Few artists: compare slugs in PHP rather than re-implementing the slug rule in SQL.
        $id = $this->visible()->get(['id', 'username'])->first(fn (User $u): bool => ArtistSlug::of((string) $u->username) === $slug)?->id;

        return $id ? $this->visible()->with(['artistData', 'timeData'])->find($id) : null;
    }
}
