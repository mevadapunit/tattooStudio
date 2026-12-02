<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/** GET /billing/admin/logs: manual plan changes (q, actionType, artistId). */
final class AdminLogsRequest extends AdminCatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'actionType' => ['nullable', 'in:all,upgrade,downgrade,manual_assign,free_plan'],
            'artistId' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'string', 'max:30'],
        ];
    }
}
