<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Customer;

/** My appointments list filters. */
final class ListAppointmentsRequest extends CustomerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'in:all,upcoming,action,past,cancelled'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'design' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'string', 'max:30'],
        ];
    }

    /** @return array{status: ?string, from: ?string, to: ?string, design: ?string, q: ?string} */
    public function filters(): array
    {
        $v = $this->validated();

        return [
            'status' => $v['status'] ?? 'all',
            'from' => $v['from'] ?? null,
            'to' => $v['to'] ?? null,
            'design' => isset($v['design']) ? trim($v['design']) : null,
            'q' => isset($v['q']) ? trim($v['q']) : null,
        ];
    }
}
