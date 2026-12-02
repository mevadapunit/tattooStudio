<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Customers;

use App\Models\Customers;

/** GET /admin/customers/availability?email=&username= (live check on the Add customer sheet). */
final class AvailabilityRequest extends CustomersRequest
{
    public function authorize(): bool
    {
        return $this->can('manage', Customers::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['email' => ['nullable', 'string', 'max:255'], 'username' => ['nullable', 'string', 'max:60']];
    }
}
