<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Money;

use App\Domain\Money\Services\ExpenseLedger;
use App\Models\ExpenseModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/** One expense row. @mixin ExpenseModel */
final class ExpenseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return app(ExpenseLedger::class)->rows(collect([$this->resource]))[0];
    }

    /** @param Collection<int, ExpenseModel> $rows @return list<array<string, mixed>> */
    public static function rows(Collection $rows): array
    {
        return app(ExpenseLedger::class)->rows($rows);
    }
}
