<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Billing;

use App\Domain\Billing\Actions\AssignPlan;
use App\Domain\Billing\Actions\GrantFreePlan;
use App\Domain\Billing\Exceptions\BillingFailure;
use App\Domain\Billing\Queries\AdminLogQuery;
use App\Domain\Billing\Queries\ArtistPlansQuery;
use App\Domain\Billing\Queries\SubscriptionReportQuery;
use App\Domain\Billing\Services\ArtistBillingProfile;
use App\Domain\Billing\Services\PlanCatalog;
use App\Domain\Billing\Services\TableExport;
use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Billing\AdminCatalogRequest;
use App\Http\Requests\Spa\Billing\AdminLogsRequest;
use App\Http\Requests\Spa\Billing\AssignPlanRequest;
use App\Http\Requests\Spa\Billing\GrantFreePlanRequest;
use App\Http\Requests\Spa\Billing\ListArtistPlansRequest;
use App\Http\Requests\Spa\Billing\ReportRequest;
use App\Http\Resources\Spa\Billing\AdminLogResource;
use App\Http\Resources\Spa\Billing\ArtistPlanCardResource;
use App\Http\Resources\Spa\Billing\ReportRowResource;
use App\Http\Resources\Spa\Billing\SubscriptionResource;
use App\Models\Subscription;
use App\Models\SubscriptionAdminLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin › Subscriptions (artist cards, manual plans, free plans, audit log) and
 * Admin › Subscription report (+ exports).
 */
final class AdminSubscriptionController extends SpaController
{
    public function __construct(
        private readonly ArtistPlansQuery $artists,
        private readonly SubscriptionPresenter $present,
    ) {}

    /** GET /billing/admin/artists?q=&tab=all|manual&plan= */
    public function artists(ListArtistPlansRequest $request): JsonResponse
    {
        $query = $this->artists->filtered($this->artists->artists($request->search()), $request->tab(), $request->plan());

        return response()->json($this->paginate($query, $request, ['id' => 'id', 'name' => 'name', 'createdAt' => 'created_at'], fn (User $a) => (new ArtistPlanCardResource($a))->resolve($request), '-id'));
    }

    /** GET /billing/admin/artists/counts?q= : tab counts + plan filter options. */
    public function counts(ListArtistPlansRequest $request, PlanCatalog $catalog): JsonResponse
    {
        return response()->json($this->artists->counts($request->search()) + [
            'plans' => $catalog->plans()->map(fn ($p) => ['id' => (int) $p->id, 'name' => (string) $p->name])->values(),
        ]);
    }

    /** GET /billing/admin/artists/{id} */
    public function show(AdminCatalogRequest $request, int $id, ArtistBillingProfile $profile): JsonResponse
    {
        return response()->json($profile->forAdmin($this->artist($id)));
    }

    /** POST /billing/admin/artists/{id}/assign */
    public function assign(AssignPlanRequest $request, int $id, AssignPlan $action): JsonResponse
    {
        $artist = $this->artist($id);
        $row = $action->handle($artist, $request->actor(), $request->data());

        return $this->ok([
            'subscription' => (new SubscriptionResource($row))->resolve($request),
            'message' => "{$artist->name} is now on {$row->plan_name} until ".$this->present->longDay($row->expires_at).'.',
        ]);
    }

    /** POST /billing/admin/artists/{id}/free-plan */
    public function freePlan(GrantFreePlanRequest $request, int $id, GrantFreePlan $action): JsonResponse
    {
        $row = $action->handle($this->artist($id), $request->actor(), $request->notes());

        return $this->ok([
            'subscription' => (new SubscriptionResource($row))->resolve($request),
            'message' => 'Free plan assigned! Plan expires on '.$this->present->longDay($row->expires_at).'.',
        ]);
    }

    /** GET /billing/admin/logs */
    public function logs(AdminLogsRequest $request, AdminLogQuery $logs): JsonResponse
    {
        $query = $logs->build($request->query('q'), $request->query('actionType'), $request->filled('artistId') ? $request->integer('artistId') : null);

        return response()->json($this->paginate($query, $request, AdminLogQuery::SORT, fn (SubscriptionAdminLog $l) => (new AdminLogResource($l))->resolve($request), '-createdAt'));
    }

    /** GET /billing/admin/report */
    public function report(ReportRequest $request, SubscriptionReportQuery $report): JsonResponse
    {
        $filters = $request->filters();
        $prices = $report->planPrices();
        $page = $this->paginate($report->build($filters), $request, SubscriptionReportQuery::SORT, fn (Subscription $s) => (new ReportRowResource($s))->withPrices($prices)->resolve($request), '-id');

        return response()->json($page + ['totals' => $report->totals($filters), 'statuses' => $report->statuses()]);
    }

    /** GET /billing/admin/report/export?format=preview|xlsx|csv|pdf&columns=&tier= */
    public function export(ReportRequest $request, SubscriptionReportQuery $report, TableExport $export): Response
    {
        return $export->send($report->export($request->filters(), $request->tier()), $request->exportFormat(), $request->columns());
    }

    private function artist(int $id): User
    {
        return User::query()->where('type', 'artist')->find($id) ?? throw BillingFailure::notFound('This artist');
    }
}
