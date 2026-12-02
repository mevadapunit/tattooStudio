<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Notifications;

use Illuminate\Foundation\Http\FormRequest;

/** GET /spa-api/notifications?unread=0|1 (or status=unread)&q=&page=&pageSize=&sort= */
final class ListNotificationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'unread' => ['nullable', 'in:0,1'],
            'status' => ['nullable', 'in:all,unread'],
            'q' => ['nullable', 'string', 'max:120'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'in:createdAt,-createdAt'],
        ];
    }

    public function unreadOnly(): bool
    {
        return $this->input('unread') === '1' || $this->input('status') === 'unread';
    }

    public function search(): ?string
    {
        $q = trim((string) $this->input('q', ''));

        return $q === '' ? null : $q;
    }
}
