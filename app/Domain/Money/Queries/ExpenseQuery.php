<?php

declare(strict_types=1);

namespace App\Domain\Money\Queries;

use App\Domain\Money\DTOs\ExpenseFilters;
use App\Domain\Money\Enums\ExpenseCategory;
use App\Domain\Money\Support\MoneyContext;
use App\Models\ExpenseModel;
use Illuminate\Database\Eloquent\Builder;

/** Expenses in the caller's scope (expense.user_id is the artist), narrowed by the filters. */
final class ExpenseQuery
{
    public const SORTS = [
        'transactionDate' => 'transaction_date',
        'amount' => 'amount',
        'category' => 'expense_type',
        'item' => 'expense_items',
        'paymentMethod' => 'payment_method',
    ];

    public function __construct(private readonly MoneyContext $ctx) {}

    /** @return Builder<ExpenseModel> */
    public function build(ExpenseFilters $f): Builder
    {
        $q = ExpenseModel::query();
        $this->ctx->scope($q, 'user_id', $f->artistId);
        $label = $f->category ? ExpenseCategory::tryFrom($f->category)?->label() : null;

        return $q
            ->when($f->status === 'active', fn (Builder $b) => $b->where('isarchive', 0))
            ->when($f->status === 'archived', fn (Builder $b) => $b->where('isarchive', 1))
            ->when($f->from, fn (Builder $b, string $d) => $b->whereDate('transaction_date', '>=', $d))
            ->when($f->to, fn (Builder $b, string $d) => $b->whereDate('transaction_date', '<=', $d))
            ->when($f->itemId, fn (Builder $b, int $i) => $b->where('expense_item_id', $i))
            ->when($label, fn (Builder $b, string $l) => $b->where('expense_type', $l))
            ->when($f->paymentMethod, fn (Builder $b, string $m) => $b->where('payment_method', $m))
            ->when($f->q, fn (Builder $b, string $s) => $b->where(fn (Builder $w) => $w->where('expense_items', 'like', "%{$s}%")->orWhere('expense_type', 'like', "%{$s}%")->orWhere('payment_method', 'like', "%{$s}%")->orWhere('note', 'like', "%{$s}%")));
    }
}
