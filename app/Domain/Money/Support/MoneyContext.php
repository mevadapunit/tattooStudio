<?php

declare(strict_types=1);

namespace App\Domain\Money\Support;

use App\Domain\Spa\Enums\PanelRole;
use App\Domain\Spa\Queries\ArtistScope;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Contracts\Database\Query\Builder as BuilderContract;
use Illuminate\Support\Collection;

/**
 * Who is using the money screens and which artists' rows they may touch: an artist their own,
 * sales the artists they created, admin everyone. Every query and lookup goes through here.
 */
final class MoneyContext
{
    public function __construct(private readonly ArtistScope $scope) {}

    public function user(): ?User
    {
        return SpaSession::user();
    }

    public function role(): ?PanelRole
    {
        return PanelRole::tryFrom((string) SpaSession::role());
    }

    public function isArtist(): bool
    {
        return $this->role() === PanelRole::Artist;
    }

    public function isAdmin(): bool
    {
        return $this->role() === PanelRole::Admin;
    }

    /** Admin and sales see many artists. */
    public function multi(): bool
    {
        return in_array($this->role(), [PanelRole::Admin, PanelRole::Sales], true);
    }

    /** @return Collection<int, int>|null null = every artist */
    public function artistIds(?int $requested = null): ?Collection
    {
        return $this->scope->ids($this->user(), $this->role(), $requested);
    }

    public function allows(?int $artistId): bool
    {
        return $this->scope->allows($this->user(), $this->role(), $artistId);
    }

    /**
     * @template T of BuilderContract
     *
     * @param  T  $query
     * @return T
     */
    public function scope(BuilderContract $query, string $column = 'artist_id', ?int $requested = null): BuilderContract
    {
        $ids = $this->artistIds($requested);
        if ($ids !== null) {
            $query->whereIn($column, $ids->all() ?: [0]);
        }

        return $query;
    }

    /**
     * The artist a write applies to: always yourself as an artist, otherwise one in your scope.
     * Null when the requested artist is missing or out of scope.
     */
    public function actingArtistId(?int $requested): ?int
    {
        if ($this->isArtist()) {
            return (int) $this->user()?->id;
        }
        if (! $requested || ! $this->allows($requested)) {
            return null;
        }

        return User::query()->whereKey($requested)->where('type', 'artist')->exists() ? $requested : null;
    }
}
