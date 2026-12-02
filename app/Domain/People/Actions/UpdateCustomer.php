<?php

declare(strict_types=1);

namespace App\Domain\People\Actions;

use App\Domain\People\DTOs\CustomerData;
use App\Models\User;

/** Admin › Edit customer: name, phone and address (username and email can't be changed). */
final class UpdateCustomer
{
    public function handle(User $customer, CustomerData $data): void
    {
        $customer->forceFill($data->profile())->save();
    }
}
