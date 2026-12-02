<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\Enums\ExpenseCategory;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Models\ExpenseItem;
use App\Models\ExpenseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Admin catalog of expense items (expense_items_new). */
final class ExpenseCatalog
{
    /** @return Builder<ExpenseItem> */
    public function query(?string $category, ?string $q): Builder
    {
        $label = $category ? ExpenseCategory::tryFrom($category)?->label() : null;

        return ExpenseItem::query()
            ->select('expense_items_new.*')
            ->selectSub(ExpenseModel::query()->selectRaw('count(*)')->whereColumn('expense.expense_item_id', 'expense_items_new.id'), 'usage')
            ->when($label, fn (Builder $b, string $l) => $b->where('expense_type', $l))
            ->when($q, fn (Builder $b, string $s) => $b->where('description', 'like', "%{$s}%"));
    }

    /** @return array<string, mixed> */
    public function row(ExpenseItem $i): array
    {
        $c = ExpenseCategory::fromLabel($i->expense_type);

        return ['id' => (int) $i->id, 'description' => $i->description, 'category' => $c?->value, 'categoryLabel' => $c?->label() ?? $i->expense_type, 'usage' => (int) ($i->usage ?? 0), 'createdAt' => $i->created_at?->toIso8601String()];
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $out = [];
        foreach (ExpenseItem::query()->selectRaw('expense_type, count(*) as n')->groupBy('expense_type')->get() as $g) {
            if ($c = ExpenseCategory::fromLabel($g->expense_type)) {
                $out[$c->value] = (int) $g->n;
            }
        }

        return $out;
    }

    public function save(string $description, ExpenseCategory $category, ?ExpenseItem $item = null): ExpenseItem
    {
        $dup = ExpenseItem::query()->where('expense_type', $category->label())->whereRaw('LOWER(description) = ?', [mb_strtolower($description)])
            ->when($item, fn (Builder $b) => $b->whereKeyNot($item->id))->exists();
        if ($dup) {
            throw MoneyFailure::invalid('That item already exists in this category.', ['description' => 'Already exists']);
        }

        return DB::transaction(function () use ($description, $category, $item): ExpenseItem {
            $item ??= new ExpenseItem;
            $item->forceFill(['description' => $description, 'expense_type' => $category->label()])->save();
            // Keep the copied text on existing expenses in sync.
            ExpenseModel::query()->where('expense_item_id', $item->id)->update(['expense_items' => $description, 'expense_type' => $category->label()]);

            return $item;
        });
    }

    public function delete(ExpenseItem $item): string
    {
        if ($item->description === 'TattooMe' && ExpenseCategory::fromLabel($item->expense_type) === ExpenseCategory::Software) {
            throw MoneyFailure::conflict("This item is used by the automatic TattooMe subscription expense and can't be deleted.");
        }
        $usage = ExpenseModel::query()->where('expense_item_id', $item->id)->count();
        $item->delete();

        return $usage ? "Item deleted. {$usage} existing expense".($usage === 1 ? '' : 's').' keep their description.' : 'Item deleted.';
    }
}
