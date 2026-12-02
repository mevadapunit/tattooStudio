<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Billing;

use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One subscriptions row (SubView): plan, price, pill, badge, dates, masked bank. @mixin Subscription */
final class SubscriptionResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return app(SubscriptionPresenter::class)->subscription($this->resource);
    }
}
