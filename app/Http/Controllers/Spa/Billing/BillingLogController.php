<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Billing;

use App\Domain\Billing\Actions\NotifyFailedPayment;
use App\Domain\Billing\Exceptions\BillingFailure;
use App\Domain\Billing\Queries\BillingLogQuery;
use App\Domain\Billing\Services\TableExport;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Billing\AdminCatalogRequest;
use App\Http\Requests\Spa\Billing\FailureLogsRequest;
use App\Http\Requests\Spa\Billing\SuccessLogsRequest;
use App\Http\Resources\Spa\Billing\FailureLogResource;
use App\Http\Resources\Spa\Billing\SuccessLogResource;
use App\Models\SubscriptionFailureLog;
use App\Models\SubscriptionSuccessLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/** Admin › Billing logs: successful payments (+ export), ACH failures and their emails. */
final class BillingLogController extends SpaController
{
    public function __construct(private readonly BillingLogQuery $logs) {}

    /** GET /billing/admin/logs/options: plan names in each log, plus artists for the filter. */
    public function options(AdminCatalogRequest $request): JsonResponse
    {
        return response()->json($this->logs->options() + [
            'artists' => User::query()->where('type', 'artist')->orderBy('name')->get(['id', 'name'])->map(fn (User $u) => ['value' => (string) $u->id, 'label' => (string) $u->name])->values(),
        ]);
    }

    /** GET /billing/admin/logs/success */
    public function success(SuccessLogsRequest $request): JsonResponse
    {
        $query = $this->successQuery($request);
        $total = (float) (clone $query)->sum('amount_paid');
        $page = $this->paginate($query, $request, BillingLogQuery::SUCCESS_SORT, fn (SubscriptionSuccessLog $l) => (new SuccessLogResource($l))->resolve($request), '-paidAt');

        return response()->json($page + ['totalAmount' => round($total, 2)]);
    }

    /** GET /billing/admin/logs/success/export?format=preview|xlsx|csv|pdf&columns= */
    public function exportSuccess(SuccessLogsRequest $request, TableExport $export): Response
    {
        $spec = $this->logs->successExport($this->successQuery($request), $request->value('from'), $request->value('to'));

        return $export->send($spec, $request->exportFormat(), $request->columns());
    }

    /** GET /billing/admin/logs/failure */
    public function failure(FailureLogsRequest $request): JsonResponse
    {
        $base = $this->logs->failures($request->query('q'), $request->filled('artistId') ? $request->integer('artistId') : null, $request->query('plan'));
        $counts = $this->logs->failureCounts($base);
        $query = (clone $base)->when($request->status(), fn ($q, $s) => $q->where('status', $s));
        $page = $this->paginate($query, $request, BillingLogQuery::FAILURE_SORT, fn (SubscriptionFailureLog $l) => (new FailureLogResource($l))->resolve($request), '-createdAt');

        return response()->json($page + ['counts' => $counts]);
    }

    /** POST /billing/admin/logs/failure/{id}/email */
    public function sendEmail(AdminCatalogRequest $request, int $id, NotifyFailedPayment $notify): JsonResponse
    {
        return $this->ok(['message' => $notify->email($this->failureLog($id))]);
    }

    /** POST /billing/admin/logs/failure/{id}/payment-link */
    public function sendPaymentLink(AdminCatalogRequest $request, int $id, NotifyFailedPayment $notify): JsonResponse
    {
        return $this->ok(['message' => $notify->link($this->failureLog($id))]);
    }

    private function successQuery(SuccessLogsRequest $request)
    {
        return $this->logs->success($request->value('q'), $request->value('from'), $request->value('to'), $request->artistId(), $request->value('plan'));
    }

    private function failureLog(int $id): SubscriptionFailureLog
    {
        return SubscriptionFailureLog::find($id) ?? throw BillingFailure::notFound('Failure log');
    }
}
