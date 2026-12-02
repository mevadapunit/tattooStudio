<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Billing;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The plan catalog: `{ plans: CatalogPlan[], sections: MatrixSection[] }` from PlanCatalog::catalog().
 *
 * @property array{plans: list<array<string, mixed>>, sections: list<array<string, mixed>>} $resource
 */
final class CatalogResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $plans = $q === '' ? $this->resource['plans'] : array_values(array_filter($this->resource['plans'], static fn (array $p): bool => str_contains(mb_strtolower($p['name']), $q)));

        return ['plans' => $plans, 'sections' => $this->resource['sections']];
    }
}
