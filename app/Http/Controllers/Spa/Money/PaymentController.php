<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Money;

use App\Domain\Billing\DTOs\ExportColumn;
use App\Domain\Billing\DTOs\ExportSpec;
use App\Domain\Billing\Services\TableExport;
use App\Domain\Money\Actions\AddInstallment;
use App\Domain\Money\Actions\ChangeInstallment;
use App\Domain\Money\Actions\ClearCardReimbursements;
use App\Domain\Money\Actions\RecordPayment;
use App\Domain\Money\Actions\UpdatePayment;
use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Queries\PaymentQuery;
use App\Domain\Money\Queries\ScopedRecords;
use App\Domain\Money\Services\AftercareState;
use App\Domain\Money\Services\MoneyDocuments;
use App\Domain\Money\Services\PaymentPresenter;
use App\Domain\Money\Services\PaymentSummary;
use App\Domain\Money\Services\ReceiptMailer;
use App\Domain\Money\Support\Mailable;
use App\Domain\Money\Support\MoneyContext;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Money\BillImageRequest;
use App\Http\Requests\Spa\Money\IdsRequest;
use App\Http\Requests\Spa\Money\InstallmentRequest;
use App\Http\Requests\Spa\Money\MoneyReadRequest;
use App\Http\Requests\Spa\Money\PaymentFiltersRequest;
use App\Http\Requests\Spa\Money\ReimburseRequest;
use App\Http\Requests\Spa\Money\StorePaymentRequest;
use App\Http\Requests\Spa\Money\UpdatePaymentRequest;
use App\Http\Resources\Spa\Money\PaymentResource;
use App\Http\Resources\Spa\Money\PaymentRowResource;
use App\Models\PaymentModel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Payments ledger and one payment: list, KPIs, export, create, edit, delete, installments, card
 * reimbursements, archive, invoice PDF, receipt / aftercare emails and the bill image.
 * ADMIN all artists, SALES the artists they created, ARTIST their own; never the front desk.
 */
final class PaymentController extends SpaController
{
    public function __construct(
        private readonly PaymentQuery $query,
        private readonly ScopedRecords $records,
        private readonly MoneyContext $ctx,
    ) {}

    public function index(PaymentFiltersRequest $request): JsonResponse
    {
        $page = $this->paginate($this->query->build($request->filters()), $request, PaymentQuery::SORTS, null, '-date');
        $page['data'] = PaymentRowResource::rows(collect($page['data']), $request);

        return response()->json($page);
    }

    public function summary(PaymentFiltersRequest $request, PaymentSummary $summary): JsonResponse
    {
        return response()->json($summary->for($request->filters()));
    }

    /** Customer filter options: customers with payments in scope. */
    public function customers(PaymentFiltersRequest $request): JsonResponse
    {
        $q = PaymentModel::query()->selectRaw('customer_id, count(*) as n')->groupBy('customer_id');
        $counts = $this->ctx->scope($q, 'artist_id', $request->filters()->artistId)->pluck('n', 'customer_id');
        $users = User::query()->whereIn('id', $counts->keys())->orderBy('name')->get(['id', 'name', 'email']);

        return response()->json($users->map(fn ($u): array => ['id' => (int) $u->id, 'name' => $u->name, 'email' => Mailable::display($u->email), 'count' => (int) ($counts[$u->id] ?? 0)])->values());
    }

    public function export(PaymentFiltersRequest $request, TableExport $export, PaymentPresenter $present): Response
    {
        $f = $request->filters();
        $rows = $present->rows($this->query->sorted($f, '-date')->limit(5000)->get());
        $ids = $this->ctx->artistIds($f->artistId);
        $mdy = fn (?string $d): string => $d ? Carbon::parse($d)->format('m/d/Y') : '';
        $cols = [
            new ExportColumn('invoice', 'Invoice', fn (array $r) => $r['id'], width: 9),
            new ExportColumn('date', 'Date', fn (array $r) => $mdy($r['date']), width: 12),
            ...($ids === null || $ids->count() > 1 ? [new ExportColumn('artist', 'Artist', fn (array $r) => $r['artist']['name'] ?? '', width: 18)] : []),
            new ExportColumn('customer', 'Customer', fn (array $r) => $r['customer']['name'], width: 20),
            new ExportColumn('medical', 'Medical', fn (array $r) => $r['consent']['submitted'] ? 'Submitted' : 'Pending', width: 11),
            new ExportColumn('design', 'Design', fn (array $r) => $r['design'] ?? '', width: 20),
            new ExportColumn('price', 'Price', fn (array $r) => $r['price'], true, true, 11),
            new ExportColumn('paid', 'Paid', fn (array $r) => $r['paid'], true, true, 11),
            new ExportColumn('due', 'Due', fn (array $r) => $r['due'], true, true, 11),
            new ExportColumn('tips', 'Tips', fn (array $r) => $r['tips'], true, true, 10),
            new ExportColumn('tipCcFees', 'Tip CC fees', fn (array $r) => $r['tipCcFees'], true, true, 11),
            new ExportColumn('ccDue', 'CC fees due', fn (array $r) => $r['ccFeesPending'], true, true, 11),
            new ExportColumn('methods', 'Methods', fn (array $r) => implode(', ', array_map(PaymentMethod::labelFor(...), $r['methods'])), width: 16),
        ];
        $subtitle = $f->from || $f->to ? $mdy($f->from).' – '.$mdy($f->to) : 'All dates';

        return $export->send(new ExportSpec('payments', 'Payments', $subtitle, $cols, $rows), (string) $request->validated('format', 'xlsx'), $request->filled('columns') ? explode(',', (string) $request->validated('columns')) : null);
    }

    public function store(StorePaymentRequest $request, RecordPayment $action): JsonResponse
    {
        return $this->ok($action->handle($request->data()));
    }

    public function show(MoneyReadRequest $request, int $id): JsonResponse
    {
        return response()->json((new PaymentResource($this->records->payment($id)))->resolve($request));
    }

    public function update(UpdatePaymentRequest $request, int $id, UpdatePayment $action): JsonResponse
    {
        $action->handle($this->records->payment($id), $request->validated());

        return $this->ok(['message' => 'Payment updated.']);
    }

    public function destroy(MoneyReadRequest $request, int $id): JsonResponse
    {
        $p = $this->records->payment($id);
        $p->delete();
        $this->removeFile($p->bill_image);

        return $this->ok(['message' => 'Payment deleted.']);
    }

    public function addInstallment(InstallmentRequest $request, int $id, AddInstallment $action): JsonResponse
    {
        return $this->ok($action->handle($this->records->payment($id), $request->data()));
    }

    public function deleteInstallment(MoneyReadRequest $request, int $id, int $index, ChangeInstallment $action): JsonResponse
    {
        return $this->ok(['message' => $action->delete($this->records->payment($id), $index)]);
    }

    public function reimburse(ReimburseRequest $request, int $id, int $index, ChangeInstallment $action): JsonResponse
    {
        return $this->ok(['message' => $action->reimburse($this->records->payment($id), $index, $request->boolean('reimbursed'))]);
    }

    public function clearOne(MoneyReadRequest $request, int $id, ClearCardReimbursements $action): JsonResponse
    {
        $n = $action->handle([$this->records->payment($id)]);

        return $this->ok(['cleared' => $n, 'message' => $n ? 'Card reimbursement cleared.' : 'Nothing left to reimburse on this payment.']);
    }

    public function clearMany(IdsRequest $request, ClearCardReimbursements $action): JsonResponse
    {
        $n = $action->handle($this->ctx->scope(PaymentModel::query()->whereIn('id', $request->ids()))->get());

        return $this->ok(['cleared' => $n, 'message' => $n ? "{$n} payment".($n === 1 ? '' : 's').' reimbursed.' : 'Nothing left to reimburse.']);
    }

    /** Archive (fully paid only, legacy rule) or restore. */
    public function archive(IdsRequest $request): JsonResponse
    {
        $ids = $request->ids();
        $q = $this->ctx->scope(PaymentModel::query()->whereIn('id', $ids));
        if (! $request->archived()) {
            $n = $q->update(['isarchive' => 0]);

            return response()->json(['updated' => $n, 'skipped' => count($ids) - $n, 'message' => "{$n} payment".($n === 1 ? '' : 's').' restored.']);
        }
        $n = $q->where(fn ($w) => $w->where('total_due', '<=', 0)->orWhereNull('total_due'))->update(['isarchive' => 1]);
        $skipped = count($ids) - $n;

        return response()->json(['updated' => $n, 'skipped' => $skipped, 'message' => "{$n} payment".($n === 1 ? '' : 's').' archived.'.($skipped ? " {$skipped} skipped (balance still due)." : '')]);
    }

    public function invoicePdf(MoneyReadRequest $request, int $id, PaymentPresenter $present, MoneyDocuments $docs): Response
    {
        $p = $this->records->payment($id);
        $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

        return response($docs->invoice($present->view($p)), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "{$disposition}; filename=\"invoice_{$p->id}.pdf\""]);
    }

    public function receipt(MoneyReadRequest $request, int $id, ReceiptMailer $mailer): JsonResponse
    {
        $r = $mailer->receipt((int) $this->records->payment($id)->id, null, true);
        if ($r === ReceiptMailer::NO_EMAIL) {
            throw MoneyFailure::badRequest('This customer has no email address on file.');
        }

        return $this->ok(['message' => 'Receipt emailed to the customer.']);
    }

    public function aftercare(MoneyReadRequest $request, int $id, AftercareState $state, ReceiptMailer $mailer): JsonResponse
    {
        $p = $this->records->payment($id);
        $s = $state->for($p);
        if ($blocker = $state->blocker($s)) {
            throw MoneyFailure::conflict($blocker);
        }
        if ($mailer->aftercare($p) === ReceiptMailer::NO_EMAIL) {
            throw MoneyFailure::badRequest('This customer has no email address on file.');
        }

        return $this->ok(['message' => 'Aftercare instructions sent.']);
    }

    public function storeBill(BillImageRequest $request, int $id): JsonResponse
    {
        $p = $this->records->payment($id);
        $path = $request->file('file')->store('public/DepositSlip');
        $old = $p->bill_image;
        $p->forceFill(['bill_image' => Storage::url($path)])->save();
        $this->removeFile($old);

        return $this->ok(['billImageUrl' => url(Storage::url($path)), 'message' => 'Bill image uploaded.']);
    }

    public function destroyBill(MoneyReadRequest $request, int $id): JsonResponse
    {
        $p = $this->records->payment($id);
        $old = $p->bill_image;
        $p->forceFill(['bill_image' => ''])->save();
        $this->removeFile($old);

        return $this->ok(['message' => 'Bill image removed.']);
    }

    private function removeFile(?string $url): void
    {
        if ($url && str_starts_with($url, '/storage/')) {
            Storage::delete('public/'.substr($url, strlen('/storage/')));
        }
    }
}
