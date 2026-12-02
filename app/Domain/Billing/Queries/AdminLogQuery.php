<?php

declare(strict_types=1);

namespace App\Domain\Billing\Queries;

use App\Models\SubscriptionAdminLog;
use Illuminate\Database\Eloquent\Builder;

/** Audit log of manual plan changes (subscription_admin_logs). */
final class AdminLogQuery
{
    public const SORT = ['createdAt' => 'created_at', 'expiryDate' => 'expiry_date'];

    public function build(?string $search, ?string $actionType, ?int $artistId): Builder
    {
        return SubscriptionAdminLog::query()
            ->with(['user:id,name,email,username,profile_image', 'admin:id,name'])
            ->when($search, fn (Builder $q, string $s) => $q->whereHas('user', fn (Builder $u) => $u->where(fn (Builder $w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%"))))
            ->when($actionType && $actionType !== 'all', fn (Builder $q) => $q->where('action_type', $actionType))
            ->when($artistId, fn (Builder $q, int $id) => $q->where('user_id', $id));
    }
}
