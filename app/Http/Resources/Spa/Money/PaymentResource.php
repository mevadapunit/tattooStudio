<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Money;

use App\Domain\Money\Services\AftercareState;
use App\Domain\Money\Services\ConsentLookup;
use App\Domain\Money\Services\PaymentPresenter;
use App\Models\PaymentModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** The payment detail screen: full view + consent gate + aftercare step. @mixin PaymentModel */
final class PaymentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return app(PaymentPresenter::class)->view($this->resource) + [
            'consent' => app(ConsentLookup::class)->forPayment($this->resource),
            'aftercare' => app(AftercareState::class)->for($this->resource),
        ];
    }
}
