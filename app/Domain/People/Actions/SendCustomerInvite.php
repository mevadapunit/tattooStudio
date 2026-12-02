<?php

declare(strict_types=1);

namespace App\Domain\People\Actions;

use App\Domain\Auth\Services\PasswordInvites;
use App\Domain\People\Exceptions\CustomersFailure;
use App\Models\User;

/** "Resend invite" / "Send password link": emails a fresh set-password link (never a password). */
final class SendCustomerInvite
{
    public function __construct(private readonly PasswordInvites $invites) {}

    public function handle(User $customer): string
    {
        if (trim((string) $customer->email) === '' || str_ends_with((string) $customer->email, '.invalid')) {
            throw CustomersFailure::badRequest('This customer has no email address we can send to.');
        }
        $this->invites->send($customer, 'customer', true);

        return "Set-password link sent to {$customer->email}.";
    }
}
