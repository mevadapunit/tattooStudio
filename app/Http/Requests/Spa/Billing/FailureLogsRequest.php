<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/** GET /billing/admin/logs/failure: q, status, artistId, plan. */
final class FailureLogsRequest extends AdminCatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:all,Pending,Retried,Resolved,Stopped'],
            'artistId' => ['nullable', 'integer', 'min:1'],
            'plan' => ['nullable', 'string', 'max:60'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function status(): ?string
    {
        $s = $this->text('status');

        return $s === 'all' ? null : $s;
    }
}
