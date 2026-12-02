<?php

declare(strict_types=1);

namespace App\Domain\Search\Services;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Spa\Enums\PanelRole;
use App\Domain\Spa\Queries\ArtistScope;
use App\Models\User;
use App\Spa\SpaSession;

/** Builds the searcher's context from the SPA session. */
final class SearchContextFactory
{
    public function __construct(private readonly ArtistScope $artists) {}

    public function forUser(User $user, PanelRole $role, bool $studioAdmin): SearchContext
    {
        // Limited Access artists don't get Customers / Payments, so search doesn't surface them either.
        $planLimited = $role === PanelRole::Artist && ! $studioAdmin && (bool) (SpaSession::plan($user, $role->value, false)['limited'] ?? false);
        $ids = $role->isStaff() ? $this->artists->ids($user, $role) : collect();

        return new SearchContext(
            role: $role,
            userId: (int) $user->id,
            studioAdmin: $studioAdmin,
            planLimited: $planLimited,
            artistIds: $ids === null ? null : $ids->map(fn ($id): int => (int) $id)->values()->all(),
        );
    }
}
