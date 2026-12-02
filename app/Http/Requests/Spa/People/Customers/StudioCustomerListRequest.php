<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Customers;

use App\Models\Customers;

/** GET /studio-customers: ?view=converted|all&walkIn=all|1|0&artistId=&q=&sort= (also the client profile reads). */
final class StudioCustomerListRequest extends CustomersRequest
{
    public function authorize(): bool
    {
        return $this->can('viewStudio', Customers::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'view' => ['nullable', 'in:converted,all'],
            'walkIn' => ['nullable', 'in:all,1,0'],
            'artistId' => ['nullable', 'string', 'max:500'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function convertedOnly(): bool
    {
        return $this->query('view', 'converted') !== 'all';
    }

    public function walkIn(): ?bool
    {
        return match ((string) $this->query('walkIn', 'all')) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }

    /** @return list<int> artist ids picked in the filter (comma separated) */
    public function artistFilter(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $this->query('artistId', ''))), fn (int $id): bool => $id > 0));
    }
}
