<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ArtistAccountRequest;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/** Admin › Artist requests ("Join as an artist" submissions): admins only. */
final class ArtistAccountRequestPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->admin();
    }

    public function view(User $user, ArtistAccountRequest $request): Response
    {
        return $this->admin();
    }

    public function decide(User $user, ArtistAccountRequest $request): Response
    {
        return $this->admin();
    }

    public function delete(User $user, ArtistAccountRequest $request): Response
    {
        return $this->admin();
    }

    private function admin(): Response
    {
        return SpaSession::role() === 'ADMIN' ? Response::allow() : Response::deny('Only admins can review artist requests.');
    }
}
