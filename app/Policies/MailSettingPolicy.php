<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/** Admin › Settings › Email (SMTP): admins only. */
final class MailSettingPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->type === 'admin';
    }
}
