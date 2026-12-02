<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Money;

use App\Domain\Money\Services\PaymentPresenter;
use App\Models\PaymentModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/** One ledger row (built in a batch by PaymentPresenter::rows so consent and settings load once). */
final class PaymentRowResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return (array) $this->resource;
    }

    /** @param Collection<int, PaymentModel> $payments @return list<array<string, mixed>> */
    public static function rows(Collection $payments, Request $request): array
    {
        return array_map(fn (array $r): array => (new self($r))->resolve($request), app(PaymentPresenter::class)->rows($payments));
    }
}
