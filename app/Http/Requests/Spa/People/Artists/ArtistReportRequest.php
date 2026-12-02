<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

use App\Domain\Billing\Services\TableExport;
use App\Domain\People\DTOs\ArtistReportFilters;
use App\Models\User;
use App\Policies\ArtistPolicy;
use Illuminate\Auth\Access\Response;
use Illuminate\Validation\Validator;

/** GET /artist-report (+ /export): q, salesRep, tier, from / to (Y-m-d), paging, export format and columns. */
final class ArtistReportRequest extends PeopleRequest
{
    protected function access(User $user): Response
    {
        return app(ArtistPolicy::class)->report($user);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'salesRep' => ['nullable', 'string', 'max:20'],
            'tier' => ['nullable', 'string', 'max:60'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', 'string', 'max:40'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'format' => ['nullable', 'in:'.implode(',', TableExport::FORMATS)],
            'columns' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['from.date_format' => 'Pick a valid date', 'to.date_format' => 'Pick a valid date'];
    }

    public function after(): array
    {
        return [function (Validator $v): void {
            $from = $this->query('from');
            $to = $this->query('to');
            if ($from && $to && $from > $to) {
                $v->errors()->add('from', 'Start date cannot be greater than end date.');
            }
        }];
    }

    public function filters(): ArtistReportFilters
    {
        return new ArtistReportFilters($this->text('q'), $this->text('salesRep'), $this->text('tier'), $this->text('from'), $this->text('to'));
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
}
