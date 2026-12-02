<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Money;

use App\Domain\Billing\DTOs\ExportColumn;
use App\Domain\Billing\DTOs\ExportSpec;
use App\Domain\Billing\Services\TableExport;
use App\Domain\Money\Actions\SaveExpense;
use App\Domain\Money\Queries\ExpenseQuery;
use App\Domain\Money\Queries\ScopedRecords;
use App\Domain\Money\Services\ExpenseLedger;
use App\Domain\Money\Support\MoneyContext;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Money\ExpenseFiltersRequest;
use App\Http\Requests\Spa\Money\IdsRequest;
use App\Http\Requests\Spa\Money\MoneyReadRequest;
use App\Http\Requests\Spa\Money\SaveExpenseRequest;
use App\Http\Resources\Spa\Money\ExpenseResource;
use App\Models\ExpenseModel;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/** Expenses: list, KPIs, item picker, printable report, export, CRUD and archive. */
final class ExpenseController extends SpaController
{
    public function __construct(
        private readonly ExpenseQuery $query,
        private readonly ScopedRecords $records,
        private readonly MoneyContext $ctx,
    ) {}

    public function index(ExpenseFiltersRequest $request): JsonResponse
    {
        $page = $this->paginate($this->query->build($request->filters()), $request, ExpenseQuery::SORTS, null, '-transactionDate');
        $page['data'] = ExpenseResource::rows(collect($page['data']));

        return response()->json($page);
    }

    public function summary(ExpenseFiltersRequest $request, ExpenseLedger $ledger): JsonResponse
    {
        return response()->json($ledger->summary($request->filters()));
    }

    public function items(MoneyReadRequest $request, ExpenseLedger $ledger): JsonResponse
    {
        return response()->json($ledger->items());
    }

    public function report(ExpenseFiltersRequest $request, ExpenseLedger $ledger): JsonResponse
    {
        return response()->json($ledger->report($request->filters()));
    }

    public function export(ExpenseFiltersRequest $request, TableExport $export): Response
    {
        $f = $request->filters();
        $rows = ExpenseResource::rows($this->query->build($f)->orderByDesc('transaction_date')->orderByDesc('id')->limit(5000)->get());
        $ids = $this->ctx->artistIds($f->artistId);
        $mdy = fn (?string $d): string => $d ? Carbon::parse($d)->format('m/d/Y') : '';
        $cols = [
            new ExportColumn('date', 'Date', fn (array $r) => $mdy($r['date']), width: 12),
            ...($ids === null || $ids->count() > 1 ? [new ExportColumn('artist', 'Artist', fn (array $r) => $r['artist']['name'], width: 18)] : []),
            new ExportColumn('category', 'Category', fn (array $r) => $r['categoryLabel'], width: 22),
            new ExportColumn('item', 'Item', fn (array $r) => $r['item'], width: 26),
            new ExportColumn('method', 'Payment method', fn (array $r) => $r['paymentMethod'] ?? '', width: 15),
            new ExportColumn('amount', 'Amount', fn (array $r) => $r['amount'], true, true, 12),
            new ExportColumn('note', 'Note', fn (array $r) => $r['note'] ?? '', width: 30),
        ];

        return $export->send(new ExportSpec('expenses', 'Expenses', $f->from || $f->to ? $mdy($f->from).' – '.$mdy($f->to) : 'All dates', $cols, $rows), (string) $request->validated('format', 'xlsx'), $request->filled('columns') ? explode(',', (string) $request->validated('columns')) : null);
    }

    public function store(SaveExpenseRequest $request, SaveExpense $action): JsonResponse
    {
        $e = $action->handle($request->validated());

        return $this->ok(['id' => (int) $e->id, 'message' => 'Expense added.']);
    }

    public function show(MoneyReadRequest $request, int $id): JsonResponse
    {
        return response()->json((new ExpenseResource($this->records->expense($id)))->resolve($request));
    }

    public function update(SaveExpenseRequest $request, int $id, SaveExpense $action): JsonResponse
    {
        $action->handle($request->validated(), $this->records->expense($id));

        return $this->ok(['message' => 'Expense updated.']);
    }

    public function destroy(MoneyReadRequest $request, int $id): JsonResponse
    {
        $this->records->expense($id)->delete();

        return $this->ok(['message' => 'Expense deleted.']);
    }

    public function archive(IdsRequest $request): JsonResponse
    {
        $n = $this->ctx->scope(ExpenseModel::query()->whereIn('id', $request->ids()), 'user_id')->update(['isarchive' => $request->archived() ? 1 : 0]);

        return response()->json(['updated' => $n, 'message' => "{$n} expense".($n === 1 ? '' : 's').' '.($request->archived() ? 'archived' : 'restored').'.']);
    }
}
