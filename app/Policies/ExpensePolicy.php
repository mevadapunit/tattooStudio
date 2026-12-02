<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Money\Support\MoneyContext;
use App\Models\ExpenseModel;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/** Expenses (expense.user_id is the artist): same scope as payments; the item catalog is admin-only. */
final class ExpensePolicy
{
    public function __construct(private readonly MoneyContext $ctx, private readonly PaymentPolicy $payments) {}

    public function viewAny(User $user): Response
    {
        return $this->payments->viewAny($user);
    }

    public function view(User $user, ExpenseModel $expense): bool
    {
        return $this->viewAny($user)->allowed() && $this->ctx->allows($expense->user_id ? (int) $expense->user_id : null);
    }

    public function update(User $user, ExpenseModel $expense): bool
    {
        return $this->view($user, $expense);
    }

    public function delete(User $user, ExpenseModel $expense): bool
    {
        return $this->view($user, $expense);
    }

    public function manageCatalog(User $user): Response
    {
        return SpaSession::role() === 'ADMIN' && ! SpaSession::isStudioAdmin() ? Response::allow() : Response::deny('Only admins can change the expense items.');
    }
}
