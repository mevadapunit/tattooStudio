<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Customers;

use App\Domain\People\Enums\CustomerListType;
use App\Models\Customers;
use Illuminate\Validation\Rule;

/** GET /admin/customers (and /counts, /export): ?q=&type=all|walkin|registered&sort=&page=&pageSize= */
final class CustomerListRequest extends CustomersRequest
{
    public function authorize(): bool
    {
        return $this->can('manage', Customers::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(CustomerListType::class)],
            'format' => ['nullable', 'in:preview,xlsx,csv,pdf'],
            'columns' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function type(): CustomerListType
    {
        return CustomerListType::tryFrom((string) $this->query('type')) ?? CustomerListType::All;
    }

    public function search(): ?string
    {
        return $this->text('q');
    }

    public function exportFormat(): string
    {
        return (string) ($this->query('format') ?: 'xlsx');
    }

    /** @return list<string>|null */
    public function exportColumns(): ?array
    {
        $cols = array_values(array_filter(explode(',', (string) $this->query('columns', ''))));

        return $cols ?: null;
    }
}
