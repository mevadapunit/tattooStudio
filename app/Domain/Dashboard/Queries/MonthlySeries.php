<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Queries;

use App\Domain\Dashboard\Support\ShopClock;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Six-month chart series: [{ month: "2026-07", a: 3, b: 1 }, …], oldest first, empty months as 0.
 * The query groups by DATE_FORMAT(column, '%Y-%m') and selects two aggregates.
 */
final class MonthlySeries
{
    public function __construct(private readonly ShopClock $clock) {}

    /**
     * @param  array{0: string, 1: string}  $keys  output names of the two aggregates
     * @param  array{0: string, 1: string}  $aggregates  SQL expressions, e.g. ['COUNT(*)', 'SUM(tips)']
     * @return list<array<string, int|float|string>>
     */
    public function build(Builder $query, string $dateExpr, array $aggregates, array $keys, bool $float = false): array
    {
        $rows = $query
            ->where(DB::raw($dateExpr), '>=', $this->clock->sixMonthsAgo()->format('Y-m-d 00:00:00'))
            ->groupBy('m')
            ->get([DB::raw("DATE_FORMAT({$dateExpr}, '%Y-%m') as m"), DB::raw("{$aggregates[0]} as a"), DB::raw("{$aggregates[1]} as b")])
            ->keyBy('m');

        $cast = fn ($v) => $float ? round((float) $v, 2) : (int) $v;

        return array_map(fn (string $m): array => [
            'month' => $m,
            $keys[0] => $cast($rows[$m]->a ?? 0),
            $keys[1] => $cast($rows[$m]->b ?? 0),
        ], $this->clock->lastMonths());
    }
}
