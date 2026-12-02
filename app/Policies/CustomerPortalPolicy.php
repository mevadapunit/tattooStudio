<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Appointment;
use App\Models\Quote;
use App\Models\User;

/**
 * Customer portal (`/account`): only a signed-in customer uses it, and only for their own quotes,
 * appointments and invoices. Lookups are already scoped (others' rows are a 404); this is the gate.
 */
final class CustomerPortalPolicy
{
    public function use(User $user): bool
    {
        return $user->type === 'customer';
    }

    public function manage(User $user, Quote|Appointment $record): bool
    {
        return $this->use($user) && (int) $record->user_id === (int) $user->id;
    }
}
