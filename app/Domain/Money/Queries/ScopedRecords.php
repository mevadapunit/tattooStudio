<?php

declare(strict_types=1);

namespace App\Domain\Money\Queries;

use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Support\MoneyContext;
use App\Models\ExpenseModel;
use App\Models\PaymentModel;

/** Loads one payment or expense in the caller's scope; anything else is a 404. */
final class ScopedRecords
{
    public function __construct(private readonly MoneyContext $ctx) {}

    public function payment(int $id): PaymentModel
    {
        $p = PaymentModel::query()->find($id);
        if (! $p || ! $this->ctx->allows($p->artist_id ? (int) $p->artist_id : null)) {
            throw MoneyFailure::notFound('Payment');
        }

        return $p;
    }

    public function expense(int $id): ExpenseModel
    {
        $e = ExpenseModel::query()->find($id);
        if (! $e || ! $this->ctx->allows($e->user_id ? (int) $e->user_id : null)) {
            throw MoneyFailure::notFound('Expense');
        }

        return $e;
    }
}
