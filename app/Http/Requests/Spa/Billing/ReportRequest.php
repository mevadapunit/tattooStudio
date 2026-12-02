<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

use App\Domain\Billing\DTOs\ReportFilters;
use App\Domain\Billing\Services\TableExport;

/** GET /billing/admin/report (+ /export with format, columns and tier). */
final class ReportRequest extends AdminCatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'plan' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:40'],
            'paymentOption' => ['nullable', 'in:all,ach,zelle,none'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'tier' => ['nullable', 'integer', 'between:1,3'],
            'format' => ['nullable', 'in:'.implode(',', TableExport::FORMATS)],
            'columns' => ['nullable', 'string', 'max:500'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'string', 'max:30'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['from.date_format' => 'Pick a valid date', 'to.date_format' => 'Pick a valid date'];
    }

    public function filters(): ReportFilters
    {
        $status = $this->text('status');

        return new ReportFilters(
            $this->text('q'),
            $this->filled('plan') ? $this->integer('plan') : null,
            $status === 'all' ? null : $status,
            (string) ($this->query('paymentOption') ?: 'all'),
            $this->text('from'),
            $this->text('to'),
        );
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

    public function tier(): ?int
    {
        return $this->filled('tier') ? $this->integer('tier') : null;
    }
}
