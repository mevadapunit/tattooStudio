<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/**
 * Password and two-step login changes: only from the account owner's own full sign-in — never a
 * front-desk (Studio Admin) session and never while an admin / sales user is signed in as them.
 */
final class AccountSecurityPolicy
{
    public function changePassword(User $actor): Response
    {
        return $this->ownSignIn() ? Response::allow() : Response::deny("You can't change this account's password while signed in as them.");
    }

    public function manageTwoFactor(User $actor): Response
    {
        if (SpaSession::isStudioAdmin()) {
            return Response::deny("Two-step login can only be changed from the account owner's own sign-in.");
        }

        return $this->impersonating() ? Response::deny("You can't change two-step login while signed in as someone else.") : Response::allow();
    }

    private function ownSignIn(): bool
    {
        return ! SpaSession::isStudioAdmin() && ! $this->impersonating();
    }

    private function impersonating(): bool
    {
        return session()->has('admin_id') || session()->has('sales_id');
    }
}
