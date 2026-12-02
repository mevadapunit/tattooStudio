<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/** GET artist plan cards: q, tab (all|manual), plan (id|none), page, pageSize, sort. */
class ListArtistPlansRequest extends AdminCatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', 'in:all,manual'],
            'plan' => ['nullable', 'string', 'max:20'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function search(): ?string
    {
        return $this->text('q');
    }

    public function tab(): string
    {
        return $this->query('tab') === 'manual' ? 'manual' : 'all';
    }

    public function plan(): ?string
    {
        return $this->text('plan');
    }
}
