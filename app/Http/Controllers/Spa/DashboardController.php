<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa;

use App\Domain\Dashboard\Services\AdminDashboard;
use App\Domain\Dashboard\Services\CustomerDashboard;
use App\Domain\Dashboard\Services\DashboardCalendar;
use App\Domain\Dashboard\Services\PlanStats;
use App\Domain\Dashboard\Services\StudioDashboard;
use App\Domain\Spa\Enums\PanelRole;
use App\Http\Requests\Spa\Dashboard\DashboardCalendarRequest;
use App\Http\Requests\Spa\Dashboard\PlanStatsRequest;
use App\Http\Resources\Spa\Dashboard\DashboardResource;
use Illuminate\Http\JsonResponse;

/**
 * Dashboard home for every panel (tattoome-next apps/api/src/modules/dashboard):
 *  GET /spa-api/dashboard           role-aware KPIs, trends, next appointments
 *  GET /spa-api/dashboard/calendar  month grid + day agenda
 *  GET /spa-api/dashboard/plans     per-plan cards (admin, sales)
 */
final class DashboardController extends SpaController
{
    public function __invoke(AdminDashboard $admin, StudioDashboard $studio, CustomerDashboard $customer): JsonResponse
    {
        $role = $this->panelRole();
        $data = match ($role) {
            PanelRole::Admin => $admin->build(),
            PanelRole::Sales, PanelRole::Artist => $studio->build($this->user(), $role, $this->isStudioAdmin()),
            PanelRole::Customer => $customer->build($this->user()),
        };

        return (new DashboardResource($data, $role->value))->response();
    }

    public function calendar(DashboardCalendarRequest $request, DashboardCalendar $calendar): JsonResponse
    {
        return response()->json($calendar->between($this->user(), $this->panelRole(), $request->from(), $request->to(), $request->artistId()));
    }

    public function plans(PlanStatsRequest $request, PlanStats $stats): JsonResponse
    {
        $ids = $this->scopedArtistIds();

        return response()->json($stats->build($ids?->all(), $request->validated('from'), $request->validated('to')));
    }

    private function panelRole(): PanelRole
    {
        return PanelRole::from((string) $this->role());
    }
}
