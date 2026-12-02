<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Customer;

use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Customer\CustomerRequest;
use App\Http\Requests\Spa\Customer\ListInvoicesRequest;
use App\Http\Resources\Spa\Customer\InvoiceResource;
use App\Models\PaymentModel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/** Customer › Invoices: own payments only, summary, PDF download (legacy download had no ownership check). */
final class InvoiceController extends SpaController
{
    public function index(ListInvoicesRequest $request): JsonResponse
    {
        $f = $request->validated();
        $query = PaymentModel::with(['artist', 'appointment', 'placementData'])
            ->where('customer_id', $request->customerId())
            ->when($f['from'] ?? null, fn (Builder $q, string $d) => $q->whereDate('date', '>=', $d))
            ->when($f['to'] ?? null, fn (Builder $q, string $d) => $q->whereDate('date', '<=', $d))
            ->when(($f['balance'] ?? 'all') === 'due', fn (Builder $q) => $q->where('total_due', '>', 0))
            ->when(($f['balance'] ?? 'all') === 'paid', fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('total_due', '<=', 0)->orWhereNull('total_due')))
            ->when($f['q'] ?? null, fn (Builder $q, string $t) => $q->where('design', 'like', '%'.addcslashes($t, '%_').'%'));

        return response()->json($this->paginate($query, $request, ['date' => 'date', 'price' => 'price', 'due' => 'total_due'], fn (PaymentModel $p): array => (new InvoiceResource($p))->resolve($request), '-date'));
    }

    public function summary(CustomerRequest $request): JsonResponse
    {
        $row = PaymentModel::where('customer_id', $request->customerId())
            ->selectRaw('count(*) as n, coalesce(sum(deposit_total),0) as paid, coalesce(sum(tips),0) as tips, coalesce(sum(total_due),0) as due')->first();

        return response()->json([
            'count' => (int) $row->n,
            'paid' => round((float) $row->paid + (float) $row->tips, 2),
            'due' => round((float) $row->due, 2),
        ]);
    }

    /** Same PDF view as the legacy download. */
    public function pdf(CustomerRequest $request, int $id): Response
    {
        $invoice = PaymentModel::with(['artist.artistData', 'appointment', 'placementData', 'customer'])
            ->where('customer_id', $request->customerId())->find($id)
            ?? throw CustomerRuleViolation::notFound('Invoice');
        $pdf = Pdf::loadView('admin.email.download-payment-invoice-pdf', [
            'appointment' => $invoice->appointment,
            'customer' => $invoice->customer,
            'artist' => $invoice->artist,
            'payment' => $invoice,
            'placement' => $invoice->placementData,
        ]);

        return $request->boolean('inline') ? $pdf->stream("invoice_{$invoice->id}.pdf") : $pdf->download("invoice_{$invoice->id}.pdf");
    }
}
