<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Notifications;

use Illuminate\Foundation\Http\FormRequest;

/** POST /spa-api/notifications/delete { ids: [1, 2, …] } (only the user's own are deleted). */
final class DeleteNotificationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'min:1'],
        ];
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_values(array_map('intval', (array) $this->validated('ids')));
    }
}
