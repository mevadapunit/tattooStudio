<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Billing;

use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\AchDetail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A saved ACH bank account; numbers are always masked. @mixin AchDetail */
final class BankAccountResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return app(SubscriptionPresenter::class)->bank($this->resource);
    }
}
