<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Billing\DTOs\FeatureData;
use App\Domain\Billing\DTOs\PlanData;
use App\Domain\Billing\Exceptions\BillingFailure;
use App\Domain\Billing\Support\BillingRules;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanFeature;
use App\Models\SubscriptionPlanFeatureValue;
use Illuminate\Support\Facades\DB;

/** Admin edits to the catalog: plan CRUD, feature CRUD, matrix cells and feature order. */
final class PlanEditor
{
    public function createPlan(PlanData $data): SubscriptionPlan
    {
        $this->assertUniqueName($data->name);

        return SubscriptionPlan::create(['name' => $data->name, 'price' => $data->price, 'description' => $data->description ?: null]);
    }

    /** Price changes apply to new subscriptions; existing rows keep their price snapshot. */
    public function updatePlan(SubscriptionPlan $plan, PlanData $data): void
    {
        $this->assertUniqueName($data->name, (int) $plan->id);
        if ((int) $plan->id === BillingRules::LIMITED_PLAN_ID && $data->price > 0) {
            throw BillingFailure::conflict('The free plan must stay at $0.', ['price' => 'The free plan must stay at $0']);
        }
        $plan->update(['name' => $data->name, 'price' => $data->price, 'description' => $data->description ?: null]);
    }

    /** Blocked while any subscription row uses the plan (deleting would orphan history). */
    public function deletePlan(SubscriptionPlan $plan): void
    {
        if ((int) $plan->id === BillingRules::LIMITED_PLAN_ID) {
            throw BillingFailure::conflict('The free plan is used for trials and Limited Access and can\'t be deleted.');
        }
        $used = Subscription::query()->where('subscription_id', $plan->id)->count();
        if ($used > 0) {
            throw BillingFailure::conflict(sprintf("%s can't be deleted: %d subscription%s it. Rename it instead.", $plan->name, $used, $used === 1 ? ' uses' : 's use'));
        }
        DB::transaction(function () use ($plan): void {
            SubscriptionPlanFeatureValue::query()->where('subscription_plan_id', $plan->id)->delete();
            $plan->delete();
        });
    }

    public function toggle(SubscriptionPlan $plan, SubscriptionPlanFeature $feature, bool $enabled): void
    {
        SubscriptionPlanFeatureValue::updateOrCreate(
            ['subscription_plan_id' => $plan->id, 'subscription_plan_feature_id' => $feature->id],
            ['is_enabled' => $enabled],
        );
    }

    /** @param list<array{id:int, sortOrder:int, sectionOrder:int}> $items */
    public function reorder(array $items): void
    {
        $ids = array_unique(array_map(static fn (array $i): int => (int) $i['id'], $items));
        if (SubscriptionPlanFeature::query()->whereIn('id', $ids)->count() !== count($ids)) {
            throw BillingFailure::notFound('Feature');
        }
        DB::transaction(function () use ($items): void {
            foreach ($items as $item) {
                SubscriptionPlanFeature::query()->whereKey($item['id'])->update(['sort_order' => $item['sortOrder'], 'section_order' => $item['sectionOrder']]);
            }
        });
    }

    public function createFeature(FeatureData $data): SubscriptionPlanFeature
    {
        return SubscriptionPlanFeature::create($data->attributes() + ['is_active' => true]);
    }

    public function updateFeature(SubscriptionPlanFeature $feature, FeatureData $data): void
    {
        $feature->update($data->attributes());
    }

    public function deleteFeature(SubscriptionPlanFeature $feature): void
    {
        DB::transaction(function () use ($feature): void {
            SubscriptionPlanFeatureValue::query()->where('subscription_plan_feature_id', $feature->id)->delete();
            $feature->delete();
        });
    }

    private function assertUniqueName(string $name, ?int $exceptId = null): void
    {
        $dupe = SubscriptionPlan::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->exists();
        if ($dupe) {
            throw BillingFailure::conflict('A plan with this name already exists.', ['name' => 'This name is already used']);
        }
    }
}
