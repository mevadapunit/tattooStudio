<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Money;

use App\Domain\Money\Enums\ExpenseCategory;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Services\ExpenseCatalog;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Money\ExpenseItemRequest;
use App\Http\Resources\Spa\Money\ExpenseItemResource;
use App\Models\ExpenseItem;
use Illuminate\Http\JsonResponse;

/** Admin › Expenses › Items: the catalog the expense form picks from. */
final class ExpenseCatalogController extends SpaController
{
    public function __construct(private readonly ExpenseCatalog $catalog) {}

    public function index(ExpenseItemRequest $request): JsonResponse
    {
        $q = $this->catalog->query($request->validated('category'), trim((string) $request->validated('q', '')) ?: null);
        $page = $this->paginate($q, $request, ['category' => 'expense_type', 'description' => 'description', 'createdAt' => 'created_at'], fn (ExpenseItem $i) => (new ExpenseItemResource($i))->resolve($request), 'category');

        return response()->json($page);
    }

    public function counts(ExpenseItemRequest $request): JsonResponse
    {
        return response()->json((object) $this->catalog->counts());
    }

    public function store(ExpenseItemRequest $request): JsonResponse
    {
        $item = $this->catalog->save(trim((string) $request->validated('description')), ExpenseCategory::from((string) $request->validated('category')));

        return $this->ok(['id' => (int) $item->id, 'message' => 'Expense item added.']);
    }

    public function update(ExpenseItemRequest $request, int $id): JsonResponse
    {
        $this->catalog->save(trim((string) $request->validated('description')), ExpenseCategory::from((string) $request->validated('category')), $this->item($id));

        return $this->ok(['message' => 'Expense item updated.']);
    }

    public function destroy(ExpenseItemRequest $request, int $id): JsonResponse
    {
        return $this->ok(['message' => $this->catalog->delete($this->item($id))]);
    }

    private function item(int $id): ExpenseItem
    {
        return ExpenseItem::query()->find($id) ?? throw MoneyFailure::notFound('Expense item');
    }
}
