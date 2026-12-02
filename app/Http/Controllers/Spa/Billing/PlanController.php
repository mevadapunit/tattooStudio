<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Billing;

use App\Domain\Billing\Exceptions\BillingFailure;
use App\Domain\Billing\Services\PlanCatalog;
use App\Domain\Billing\Services\PlanEditor;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Billing\AdminCatalogRequest;
use App\Http\Requests\Spa\Billing\ReorderFeaturesRequest;
use App\Http\Requests\Spa\Billing\SaveFeatureRequest;
use App\Http\Requests\Spa\Billing\SavePlanRequest;
use App\Http\Requests\Spa\Billing\ToggleFeatureRequest;
use App\Http\Resources\Spa\Billing\CatalogResource;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanFeature;
use Illuminate\Http\JsonResponse;

/** Admin › Plans & features: plan CRUD, the feature × plan matrix, feature CRUD and order. */
final class PlanController extends SpaController
{
    public function __construct(private readonly PlanCatalog $catalog, private readonly PlanEditor $editor) {}

    /** GET /billing/admin/plans?inactive=1&q= */
    public function index(AdminCatalogRequest $request): JsonResponse
    {
        return response()->json((new CatalogResource($this->catalog->catalog($request->query('inactive') === '1')))->resolve($request));
    }

    /** POST /billing/admin/plans */
    public function store(SavePlanRequest $request): JsonResponse
    {
        $plan = $this->editor->createPlan($request->data());

        return response()->json(['id' => $plan->id, 'message' => "{$plan->name} created."]);
    }

    /** PUT /billing/admin/plans/{id} */
    public function update(SavePlanRequest $request, int $id): JsonResponse
    {
        $this->editor->updatePlan($this->plan($id), $request->data());

        return $this->ok(['message' => 'Plan saved.']);
    }

    /** DELETE /billing/admin/plans/{id} */
    public function destroy(AdminCatalogRequest $request, int $id): JsonResponse
    {
        $plan = $this->plan($id);
        $this->editor->deletePlan($plan);

        return $this->ok(['message' => "{$plan->name} deleted."]);
    }

    /** POST /billing/admin/features/toggle */
    public function toggle(ToggleFeatureRequest $request): JsonResponse
    {
        $plan = $this->plan($request->integer('planId'));
        $feature = $this->feature($request->integer('featureId'));
        $on = $request->boolean('isEnabled');
        $this->editor->toggle($plan, $feature, $on);

        return $this->ok(['isEnabled' => $on, 'message' => "{$feature->name} ".($on ? 'enabled' : 'disabled')." for {$plan->name}."]);
    }

    /** POST /billing/admin/features/reorder */
    public function reorder(ReorderFeaturesRequest $request): JsonResponse
    {
        $this->editor->reorder($request->items());

        return $this->ok(['message' => 'Order saved.']);
    }

    /** POST /billing/admin/features */
    public function storeFeature(SaveFeatureRequest $request): JsonResponse
    {
        $feature = $this->editor->createFeature($request->data());

        return response()->json(['id' => $feature->id, 'message' => 'Feature added.']);
    }

    /** PUT /billing/admin/features/{id} */
    public function updateFeature(SaveFeatureRequest $request, int $id): JsonResponse
    {
        $this->editor->updateFeature($this->feature($id), $request->data());

        return $this->ok(['message' => 'Feature saved.']);
    }

    /** DELETE /billing/admin/features/{id} */
    public function destroyFeature(AdminCatalogRequest $request, int $id): JsonResponse
    {
        $feature = $this->feature($id);
        $this->editor->deleteFeature($feature);

        return $this->ok(['message' => "{$feature->name} deleted."]);
    }

    private function plan(int $id): SubscriptionPlan
    {
        return SubscriptionPlan::find($id) ?? throw BillingFailure::notFound('Plan');
    }

    private function feature(int $id): SubscriptionPlanFeature
    {
        return SubscriptionPlanFeature::find($id) ?? throw BillingFailure::notFound('Feature');
    }
}
