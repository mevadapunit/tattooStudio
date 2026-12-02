<?php

declare(strict_types=1);

namespace App\Domain\Money\Actions;

use App\Domain\Money\Enums\ExpenseCategory;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Support\Money;
use App\Domain\Money\Support\MoneyContext;
use App\Models\ExpenseItem;
use App\Models\ExpenseModel;

/** Create or update an expense; the catalog item's description and category are copied onto the row. */
final class SaveExpense
{
    public function __construct(private readonly MoneyContext $ctx) {}

    /** @param array<string, mixed> $v validated input */
    public function handle(array $v, ?ExpenseModel $expense = null): ExpenseModel
    {
        $requested = isset($v['artistId']) ? (int) $v['artistId'] : null;
        $artistId = $expense && (! $requested || $requested === (int) $expense->user_id)
            ? (int) $expense->user_id
            : ($this->ctx->actingArtistId($requested) ?? throw MoneyFailure::invalid('Please select an artist.', ['artistId' => 'Please select an artist.']));
        $item = ExpenseItem::query()->find((int) $v['expenseItemId'])
            ?? throw MoneyFailure::invalid('Please select an expense item.', ['expenseItemId' => 'Please select an expense item.']);

        $expense ??= new ExpenseModel;
        $expense->forceFill([
            'user_id' => $artistId,
            'transaction_date' => $v['transactionDate'],
            'payment_method' => $v['paymentMethod'],
            'amount' => Money::round((float) $v['amount']),
            'expense_item_id' => $item->id,
            'expense_items' => $item->description,
            'expense_type' => ExpenseCategory::fromLabel($item->expense_type)?->label() ?? $item->expense_type,
            'note' => isset($v['note']) && trim((string) $v['note']) !== '' ? trim((string) $v['note']) : null,
        ]);
        if (! $expense->exists) {
            $expense->isarchive = 0;
        }
        $expense->save();

        return $expense;
    }
}
