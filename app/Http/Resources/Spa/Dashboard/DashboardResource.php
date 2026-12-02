<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The dashboard payload: { role, kpis, trend?, nextAppointments?, subscription?, recentArtists?, extras? }.
 * The services already build camelCase arrays; this adds the role and drops absent sections.
 *
 * @property array<string, mixed> $resource
 */
final class DashboardResource extends JsonResource
{
    public static $wrap = null;

    public function __construct(array $resource, private readonly string $role)
    {
        parent::__construct($resource);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['role' => $this->role] + array_filter($this->resource, fn ($v) => $v !== null);
    }
}
