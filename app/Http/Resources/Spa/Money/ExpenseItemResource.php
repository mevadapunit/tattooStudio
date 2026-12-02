<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Money;

use App\Domain\Money\Services\ExpenseCatalog;
use App\Models\ExpenseItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** An expense catalog item with its usage count. @mixin ExpenseItem */
final class ExpenseItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return app(ExpenseCatalog::class)->row($this->resource);
    }
}
