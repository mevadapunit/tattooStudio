<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Spa\Enums\PanelRole;
use App\Domain\Spa\Queries\ArtistScope;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/**
 * The artist profile form: admins and sales reps create artists and edit the ones they may see
 * (sales: the artists they created); an artist edits their own profile (never the front desk).
 * Registered as the `artist-form.*` abilities in PeopleServiceProvider.
 */
final class ArtistFormPolicy
{
    public function __construct(private readonly ArtistScope $scope) {}

    public function create(User $user): Response
    {
        return in_array($this->role(), [PanelRole::Admin, PanelRole::Sales], true)
            ? Response::allow()
            : Response::deny('Only admins and the sales team can add artists.');
    }

    public function update(User $user, User $artist): Response
    {
        if (! in_array($this->role(), [PanelRole::Admin, PanelRole::Sales], true)) {
            return Response::deny('Only admins and the sales team can edit artists.');
        }

        return $artist->type === 'artist' && $this->scope->allows($user, $this->role(), (int) $artist->id)
            ? Response::allow()
            : Response::denyAsNotFound('This artist was not found.');
    }

    public function editOwn(User $user): Response
    {
        if ($this->role() !== PanelRole::Artist) {
            return Response::deny('Only artists have a shop profile.');
        }

        return SpaSession::isStudioAdmin()
            ? Response::deny('This section is not available for Studio Admin. You can use Dashboard, Walk-ins and Appointments.')
            : Response::allow();
    }

    /** Date reading and form options: anyone who can use one of the forms. */
    public function useTools(User $user): Response
    {
        return in_array($this->role(), [PanelRole::Admin, PanelRole::Sales, PanelRole::Artist], true) && ! SpaSession::isStudioAdmin()
            ? Response::allow()
            : Response::deny();
    }

    private function role(): ?PanelRole
    {
        return PanelRole::tryFrom((string) SpaSession::role());
    }
}
