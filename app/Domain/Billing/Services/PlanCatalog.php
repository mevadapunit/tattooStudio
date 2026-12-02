<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Enums\FeatureSection;
use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanFeature;
use App\Models\SubscriptionPlanFeatureValue;
use Illuminate\Support\Collection;

/**
 * The plan catalog: plans by price with usage counts, and the feature × plan matrix grouped by
 * section (one query for every value instead of per-cell lookups).
 */
final class PlanCatalog
{
    public function __construct(private readonly SubscriptionPresenter $present) {}

    /** @return Collection<int, SubscriptionPlan> */
    public function plans(): Collection
    {
        return SubscriptionPlan::query()->orderBy('price')->orderBy('id')->get();
    }

    /**
     * @return array{plans: list<array<string, mixed>>, sections: list<array{section:string, features: list<array<string, mixed>>}>}
     */
    public function catalog(bool $includeInactive = false): array
    {
        $plans = $this->plans();
        $features = SubscriptionPlanFeature::query()
            ->when(! $includeInactive, fn ($q) => $q->where('is_active', true))
            ->orderBy('section_order')->orderBy('section')->orderBy('sort_order')->orderBy('id')
            ->get();
        $values = SubscriptionPlanFeatureValue::query()
            ->whereIn('subscription_plan_feature_id', $features->pluck('id'))
            ->get()
            ->groupBy('subscription_plan_feature_id');

        $usage = Subscription::query()->selectRaw('subscription_id, count(*) as c')->groupBy('subscription_id')->pluck('c', 'subscription_id');
        $activeIds = $features->where('is_active', true)->pluck('id');
        $featureCounts = SubscriptionPlanFeatureValue::query()
            ->where('is_enabled', true)
            ->whereIn('subscription_plan_feature_id', $activeIds)
            ->selectRaw('subscription_plan_id, count(*) as c')->groupBy('subscription_plan_id')->pluck('c', 'subscription_plan_id');

        return [
            'plans' => $plans->map(fn (SubscriptionPlan $p): array => $this->present->plan($p) + [
                'subscriptions' => (int) ($usage[$p->id] ?? 0),
                'featureCount' => (int) ($featureCounts[$p->id] ?? 0),
            ])->values()->all(),
            'sections' => $this->sections($features, $values, $plans),
        ];
    }

    /**
     * @param  Collection<int, SubscriptionPlanFeature>  $features
     * @param  Collection<int|string, Collection<int, SubscriptionPlanFeatureValue>>  $values
     * @param  Collection<int, SubscriptionPlan>  $plans
     * @return list<array{section:string, features: list<array<string, mixed>>}>
     */
    private function sections(Collection $features, Collection $values, Collection $plans): array
    {
        $grouped = $features->groupBy(fn (SubscriptionPlanFeature $f): string => strtoupper((string) $f->section));
        $known = collect(FeatureSection::ordered())->intersect($grouped->keys())->values();
        $order = $known->merge($grouped->keys()->diff($known))->values();

        return $order->map(fn (string $section): array => [
            'section' => $section,
            'features' => $grouped->get($section, collect())->map(function (SubscriptionPlanFeature $f) use ($plans, $values): array {
                $own = $values->get($f->id, collect())->keyBy('subscription_plan_id');

                return [
                    'id' => (int) $f->id,
                    'name' => (string) $f->name,
                    'note' => $f->note,
                    'sortOrder' => (int) $f->sort_order,
                    'sectionOrder' => (int) $f->section_order,
                    'isActive' => (bool) $f->is_active,
                    // An object keyed by plan id (a plain array with int keys would be re-indexed into a list).
                    'values' => (object) $plans->mapWithKeys(fn (SubscriptionPlan $p): array => [(string) $p->id => (bool) ($own->get($p->id)?->is_enabled ?? false)])->all(),
                ];
            })->values()->all(),
        ])->values()->all();
    }
}
