<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

use App\Models\User;
use App\Policies\ArtistPolicy;
use Illuminate\Auth\Access\Response;

/** DELETE /artists/{id}: admins only. */
final class ArtistDeleteRequest extends PeopleRequest
{
    protected function access(User $user): Response
    {
        return app(ArtistPolicy::class)->delete($user);
    }
}
