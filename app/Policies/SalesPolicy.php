<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/** Admin › Sales team: admins only (the legacy screens also let sales and artists in). */
final class SalesPolicy
{
    public function manage(User $user, ?User $sales = null): Response
    {
        if (SpaSession::role() !== 'ADMIN') {
            return Response::deny('Only admins can manage the sales team.');
        }

        return $sales === null || $sales->type === 'sales' ? Response::allow() : Response::denyAsNotFound();
    }
}
