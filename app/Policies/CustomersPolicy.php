<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Spa\Enums\PanelRole;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/**
 * Customers (App\Models\Customers; the records are `users` rows of type customer).
 *
 *  - Admin › Customers (list, detail, add, edit, invite, delete): admins only.
 *  - Studio › Customers and the client profile: artists (not the front desk, not on the
 *    Limited Access plan) and sales. Which customers each one sees is the query layer's job
 *    (App\Domain\People\Queries\CustomerQuery); anything outside it is a 404.
 */
final class CustomersPolicy
{
    public function manage(User $user): Response
    {
        return $this->role() === PanelRole::Admin ? Response::allow() : Response::deny('Only admins can manage customers.');
    }

    public function delete(User $user): Response
    {
        return $this->role() === PanelRole::Admin ? Response::allow() : Response::deny('Only admins can delete customers.');
    }

    public function viewStudio(User $user): Response
    {
        $role = $this->role();
        if ($role === PanelRole::Sales || $role === PanelRole::Admin) {
            return Response::allow();
        }
        if ($role !== PanelRole::Artist || SpaSession::isStudioAdmin()) {
            return Response::deny('You don’t have access to this area.');
        }
        $plan = SpaSession::plan($user, $role->value, false);

        return $plan['limited'] ? Response::deny((string) $plan['message'], 'PLAN_RESTRICTED') : Response::allow();
    }

    private function role(): ?PanelRole
    {
        return PanelRole::tryFrom((string) SpaSession::role());
    }
}
