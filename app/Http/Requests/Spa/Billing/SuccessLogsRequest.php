<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

use App\Domain\Billing\Services\TableExport;

/** GET /billing/admin/logs/success (+ /export). */
final class SuccessLogsRequest extends AdminCatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'artistId' => ['nullable', 'integer', 'min:1'],
            'plan' => ['nullable', 'string', 'max:60'],
            'format' => ['nullable', 'in:'.implode(',', TableExport::FORMATS)],
            'columns' => ['nullable', 'string', 'max:500'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function artistId(): ?int
    {
        return $this->filled('artistId') ? $this->integer('artistId') : null;
    }

    public function exportFormat(): string
    {
        return (string) ($this->query('format') ?: 'xlsx');
    }

    /** @return list<string>|null */
    public function columns(): ?array
    {
        $cols = array_values(array_filter(explode(',', (string) $this->query('columns', ''))));

        return $cols ?: null;
    }

    public function value(string $key): ?string
    {
        return $this->text($key);
    }
}
