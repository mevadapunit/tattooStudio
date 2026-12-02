<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Spa\Enums\PanelRole;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/**
 * Artist management (Admin › Artists, Sales › My artists). Artists are users, so the abilities are
 * registered by name (`people.artists.*`) in PeopleServiceProvider. Which artists a sales user may
 * touch is decided by App\Domain\People\Queries\ArtistDirectory (anything else is a 404).
 */
final class ArtistPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->staff() ? Response::allow() : Response::deny('Only admins and the sales team can manage artists.');
    }

    public function manage(User $user, ?User $artist = null): Response
    {
        if (! $this->staff()) {
            return Response::deny('Only admins and the sales team can manage artists.');
        }

        return $artist === null || $artist->type === 'artist' ? Response::allow() : Response::denyAsNotFound();
    }

    public function delete(User $user, ?User $artist = null): Response
    {
        return $this->role() === PanelRole::Admin ? Response::allow() : Response::deny('Only admins can delete artists.');
    }

    public function report(User $user): Response
    {
        return $this->role() === PanelRole::Admin ? Response::allow() : Response::deny('Only admins can see the artist report.');
    }

    private function staff(): bool
    {
        return in_array($this->role(), [PanelRole::Admin, PanelRole::Sales], true) && ! SpaSession::isStudioAdmin();
    }

    private function role(): ?PanelRole
    {
        return PanelRole::tryFrom((string) SpaSession::role());
    }
}
