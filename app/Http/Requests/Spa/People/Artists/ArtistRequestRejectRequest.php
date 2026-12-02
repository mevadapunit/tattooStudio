<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

/** POST /artist-requests/{id}/reject: optional note included in the email. */
final class ArtistRequestRejectRequest extends ArtistRequestAccessRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reason' => ['nullable', 'string', 'max:1000']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['reason.max' => 'At most 1000 characters'];
    }

    public function reason(): ?string
    {
        return $this->text('reason');
    }
}
