<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Billing;

use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One row of Admin › Subscription report (bank numbers masked). @mixin Subscription */
final class ReportRowResource extends JsonResource
{
    /** @var array<int, float> Current catalog price by plan id. */
    private array $prices = [];

    /** @param array<int, float> $prices */
    public function withPrices(array $prices): self
    {
        $this->prices = $prices;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $present = app(SubscriptionPresenter::class);
        $planId = $present->planIdOf($this->resource);

        return [
            'id' => (int) $this->id,
            'artist' => $present->artist($this->user),
            'planName' => (string) $this->plan_name,
            'badge' => $present->badge($this->resource),
            'price' => (float) $this->subscription_plan,
            'currentPrice' => $planId !== null && isset($this->prices[$planId]) ? $this->prices[$planId] : null,
            'amountPaid' => (float) ($this->amount_paid ?? 0),
            'bank' => ['name' => $this->ach_bank_name, 'account' => $present->mask($this->ach_account_number), 'routing' => $present->mask($this->ach_routing_number)],
            'paymentOption' => $this->payment_option,
            'status' => $this->status,
            'pill' => $present->pill($this->resource),
            'isPlanActive' => (int) $this->is_plan_active === 1,
            'startDate' => $present->day($this->subscription_date),
            'expiresAt' => $present->day($this->expires_at),
            'createdAt' => $present->stamp($this->created_at),
        ];
    }
}
