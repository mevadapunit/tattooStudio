<?php

declare(strict_types=1);

namespace App\Domain\Customer\Services;

use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Models\BodyPlacementMapping;
use App\Models\Quote;
use Illuminate\Support\Collection;

/** Body map zones (`body_placement_mappings`): keys like "front-chest-left" ↔ placement titles. */
final class BodyZones
{
    /** @var Collection<string, array{name: string, placement: ?string}>|null */
    private ?Collection $rows = null;

    /** @return Collection<string, array{name: string, placement: ?string}> */
    public function all(): Collection
    {
        return $this->rows ??= BodyPlacementMapping::query()
            ->leftJoin('placements', 'placements.id', '=', 'body_placement_mappings.placement_id')
            ->get(['body_placement_mappings.body_placement_value as value', 'body_placement_mappings.body_placement_name as name', 'placements.title as placement'])
            ->keyBy('value')
            ->map(fn ($r): array => ['name' => (string) $r->name, 'placement' => $r->placement]);
    }

    /** @return list<string> */
    public function parse(?string $value): array
    {
        return array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $value)))));
    }

    /**
     * Validated zone keys → placement summary ("Forearm, Upper Arm").
     *
     * @param  list<string>  $zones
     */
    public function placementFor(array $zones): ?string
    {
        if ($zones === []) {
            return null;
        }
        $torso = fn (string $z): bool => (bool) preg_match('/^(?:front-(?:chest-left|chest-right|abdomen|hip-left|hip-right)|back-(?:shoulderblade|loin)-(?:left|right))$/', $z);
        if (count($zones) > 2 || (count($zones) === 2 && ! ($torso($zones[0]) && $torso($zones[1])))) {
            throw CustomerRuleViolation::invalid('Pick one body area, or two on the chest, stomach or back', ['frontBackView' => 'Pick one body area, or two on the chest, stomach or back']);
        }
        $all = $this->all();
        foreach ($zones as $zone) {
            if (! $all->has($zone)) {
                throw CustomerRuleViolation::invalid('Pick a body area from the map.', ['frontBackView' => 'Unknown body area.']);
            }
        }
        $titles = array_values(array_unique(array_filter(array_map(fn (string $z): ?string => $all[$z]['placement'] ?? $all[$z]['name'], $zones))));

        return $titles ? implode(', ', $titles) : null;
    }

    public function placementOf(Quote $quote): ?string
    {
        if ($quote->placement) {
            return (string) $quote->placement;
        }
        $all = $this->all();
        $names = array_map(fn (string $z): string => $all[$z]['placement'] ?? $all[$z]['name'] ?? ucwords(str_replace('-', ' ', $z)), $this->parse($quote->front_back_view));

        return $names ? implode(', ', array_values(array_unique($names))) : null;
    }

    /** Lookup list for the map: [{ value, name, placementTitle }]. @return list<array<string, ?string>> */
    public function lookups(): array
    {
        return $this->all()->map(fn (array $r, string $v): array => ['value' => $v, 'name' => $r['name'], 'placementTitle' => $r['placement']])->values()->all();
    }
}
