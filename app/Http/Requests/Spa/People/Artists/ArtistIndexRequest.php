<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

use App\Domain\Billing\Services\TableExport;
use App\Domain\People\Enums\ArtistStatus;
use App\Models\User;
use App\Policies\ArtistPolicy;
use Illuminate\Auth\Access\Response;
use Illuminate\Validation\Rule;

/** GET /artists (+ /export): q, status tab, sort, paging; export format and columns. */
final class ArtistIndexRequest extends PeopleRequest
{
    protected function access(User $user): Response
    {
        return app(ArtistPolicy::class)->viewAny($user);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ArtistStatus::class)],
            'sort' => ['nullable', 'string', 'max:30'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'format' => ['nullable', 'in:'.implode(',', TableExport::FORMATS)],
            'columns' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function status(): ArtistStatus
    {
        return ArtistStatus::tryFrom((string) $this->query('status')) ?? ArtistStatus::All;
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
    public function columns(): ?array
    {
        $cols = array_values(array_filter(explode(',', (string) $this->query('columns', ''))));

        return $cols ?: null;
    }
}
