<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Money\Support\MoneyContext;
use App\Models\PaymentModel;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/**
 * Payments: an artist their own, sales the artists they created, admin all. Never the front desk
 * (Studio Admin). Out-of-scope rows are answered with 404 by the lookup before this runs.
 */
final class PaymentPolicy
{
    public function __construct(private readonly MoneyContext $ctx) {}

    public function viewAny(User $user): Response
    {
        if (SpaSession::isStudioAdmin()) {
            return Response::deny('Payments, expenses and reports are only available to the artist account.');
        }

        return in_array(SpaSession::role(), ['ADMIN', 'SALES', 'ARTIST'], true) ? Response::allow() : Response::deny('You do not have access to this area.');
    }

    public function view(User $user, PaymentModel $payment): bool
    {
        return $this->viewAny($user)->allowed() && $this->ctx->allows($payment->artist_id ? (int) $payment->artist_id : null);
    }

    public function update(User $user, PaymentModel $payment): bool
    {
        return $this->view($user, $payment);
    }

    public function delete(User $user, PaymentModel $payment): bool
    {
        return $this->view($user, $payment);
    }
}
