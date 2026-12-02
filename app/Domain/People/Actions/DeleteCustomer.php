<?php

declare(strict_types=1);

namespace App\Domain\People\Actions;

use App\Domain\Auth\Services\SessionRegistry;
use App\Models\Customers;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Admin › Delete customer: signs them out everywhere and removes the account, so they can no
 * longer log in. Their appointments, forms and payments stay in the artists' records.
 */
final class DeleteCustomer
{
    public function __construct(private readonly SessionRegistry $sessions) {}

    public function handle(User $customer): void
    {
        $this->sessions->revokeAll((int) $customer->id);
        DB::transaction(function () use ($customer): void {
            Customers::query()->where('user_id', $customer->id)->delete();
            $customer->delete();
        });
    }
}
