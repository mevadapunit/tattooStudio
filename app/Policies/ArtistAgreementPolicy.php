<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Spa\SpaSession;

/** The artist license agreement: only the artist themself (not the front desk) views and signs it. */
final class ArtistAgreementPolicy
{
    public function view(User $user): bool
    {
        return $user->type === 'artist' && ! SpaSession::isStudioAdmin();
    }

    public function sign(User $user): bool
    {
        return $this->view($user);
    }
}
