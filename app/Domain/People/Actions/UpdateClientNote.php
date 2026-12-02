<?php

declare(strict_types=1);

namespace App\Domain\People\Actions;

use App\Models\User;

/** Studio › Client profile private note (users.note), shared by the artist's team. */
final class UpdateClientNote
{
    public function handle(User $customer, ?string $note): void
    {
        $note = trim((string) $note);
        $customer->forceFill(['note' => $note === '' ? null : $note])->save();
    }
}
