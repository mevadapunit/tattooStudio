<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Billing;

use App\Domain\Billing\Queries\ArtistPlansQuery;
use App\Domain\Billing\Services\PlanCatalog;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Billing\SalesArtistPlansRequest;
use App\Http\Resources\Spa\Billing\ArtistPlanCardResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/** Sales › Subscriptions: the rep's own artists with their current plan (read-only). */
final class SalesSubscriptionController extends SpaController
{
    public function __construct(private readonly ArtistPlansQuery $artists) {}

    /** GET /billing/sales/artists?q=&plan= */
    public function index(SalesArtistPlansRequest $request): JsonResponse
    {
        $query = $this->artists->filtered($this->mine($request->search()), 'all', $request->plan());

        return response()->json($this->paginate($query, $request, ['name' => 'name', 'id' => 'id'], fn (User $a) => (new ArtistPlanCardResource($a))->resolve($request), 'name'));
    }

    /** GET /billing/sales/artists/counts */
    public function counts(SalesArtistPlansRequest $request, PlanCatalog $catalog): JsonResponse
    {
        $plans = $catalog->plans()->map(fn ($p): array => ['id' => (int) $p->id, 'name' => (string) $p->name])->values()->all();

        return response()->json($this->artists->planCounts($this->mine(null), $plans));
    }

    private function mine(?string $search): Builder
    {
        return $this->artistScope($this->artists->artists($search), 'id');
    }
}
