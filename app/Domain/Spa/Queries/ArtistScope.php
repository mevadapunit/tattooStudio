<?php

declare(strict_types=1);

namespace App\Domain\Spa\Queries;

use App\Domain\Spa\Enums\PanelRole;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Which artists' rows a panel user may see: ARTIST → themselves, SALES → the artists they
 * created (users.created_by, as in the Blade app), ADMIN → every artist (null = no filter).
 * An optional requested artist narrows the set, never widens it.
 */
final class ArtistScope
{
    /** @return Collection<int, int>|null null means "all artists" */
    public function ids(?User $user, ?PanelRole $role, ?int $requested = null): ?Collection
    {
        if ($user === null || $role === null) {
            return collect();
        }

        return match ($role) {
            PanelRole::Artist => collect([(int) $user->id]),
            PanelRole::Sales => User::query()
                ->where('type', 'artist')
                ->where('created_by', $user->id)
                ->when($requested, fn ($q) => $q->where('id', $requested))
                ->pluck('id')
                ->map(fn ($id): int => (int) $id),
            PanelRole::Admin => $requested ? collect([$requested]) : null,
            PanelRole::Customer => collect(),
        };
    }

    public function allows(?User $user, ?PanelRole $role, ?int $artistId): bool
    {
        $ids = $this->ids($user, $role);

        return $ids === null || ($artistId !== null && $artistId > 0 && $ids->contains($artistId));
    }
}
