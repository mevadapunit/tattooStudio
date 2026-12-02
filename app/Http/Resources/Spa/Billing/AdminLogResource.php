<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Billing;

use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\SubscriptionAdminLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One manual plan change in the audit log. @mixin SubscriptionAdminLog */
final class AdminLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $present = app(SubscriptionPresenter::class);

        return [
            'id' => (int) $this->id,
            'artist' => $present->artist($this->user) ?? ['id' => (int) $this->user_id, 'name' => 'Deleted artist', 'email' => '', 'username' => null, 'avatarUrl' => null],
            'admin' => $this->admin?->name ?? 'Admin',
            'oldPlan' => $this->old_plan_name ? ['name' => $this->old_plan_name, 'price' => $this->old_plan_price === null ? null : (float) $this->old_plan_price] : null,
            'newPlan' => ['name' => $this->new_plan_name, 'price' => $this->new_plan_price === null ? null : (float) $this->new_plan_price],
            'expiryDate' => $present->day($this->expiry_date),
            'actionType' => $this->action_type,
            'duration' => $this->duration(),
            'notes' => $this->notes,
            'createdAt' => $present->stamp($this->created_at),
        ];
    }

    private function duration(): string
    {
        $years = (int) $this->manual_years;

        return match (true) {
            $years > 0 => $years.' year'.($years === 1 ? '' : 's'),
            $this->duration_type === 'manual' => 'Custom date',
            $this->duration_type === 'free_plan' => '2 months',
            default => 'Auto (1 year)',
        };
    }
}
