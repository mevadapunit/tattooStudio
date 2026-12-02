<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

use App\Models\User;
use App\Policies\SalesPolicy;
use Illuminate\Auth\Access\Response;

/** Admin › Sales team: list, detail, invite, avatar removal, sign in as. Admins only. */
class SalesAccessRequest extends PeopleRequest
{
    protected function access(User $user): Response
    {
        return app(SalesPolicy::class)->manage($user);
    }
}
