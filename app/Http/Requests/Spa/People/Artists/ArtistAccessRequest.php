<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

use App\Models\User;
use App\Policies\ArtistPolicy;
use Illuminate\Auth\Access\Response;

/** Read or act on one artist (detail, hold, invite, sign in as): admins and their sales rep. */
class ArtistAccessRequest extends PeopleRequest
{
    protected function access(User $user): Response
    {
        return app(ArtistPolicy::class)->manage($user);
    }
}
