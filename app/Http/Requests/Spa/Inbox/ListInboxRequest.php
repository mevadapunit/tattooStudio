<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Inbox;

/** GET /spa-api/admin/{contact|advertise}?q=&userType=&status=&from=&to=&page=&pageSize=&sort= (and /counts). */
final class ListInboxRequest extends InboxRequest
{
    public function authorize(): bool
    {
        return $this->allows('viewAny');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'userType' => ['nullable', 'in:all,CUSTOMER,ARTIST'],
            'status' => ['nullable', 'in:all,PENDING,APPROVED,REJECTED'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'string', 'max:30'],
        ];
    }
}
