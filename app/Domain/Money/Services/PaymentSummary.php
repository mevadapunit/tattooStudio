<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\DTOs\PaymentFilters;
use App\Domain\Money\Queries\PaymentQuery;
use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Money;
use App\Models\PaymentModel;
use Carbon\CarbonImmutable;

/** Ledger KPIs, the revenue chart series and the tab counts (same filters as the list). */
final class PaymentSummary
{
    public function __construct(
        private readonly PaymentQuery $query,
        private readonly PaymentMath $math,
        private readonly ArtistSettings $settings,
    ) {}

    /** @return array<string, mixed> */
    public function for(PaymentFilters $f): array
    {
        ['totals' => $totals, 'points' => $points] = $this->kpis($f);

        $previous = null;
        if ($f->from && $f->to) {
            $from = CarbonImmutable::parse($f->from);
            $days = $from->diffInDays(CarbonImmutable::parse($f->to)) + 1;
            $prev = $this->kpis($f->with(['from' => $from->subDays($days)->toDateString(), 'to' => $from->subDay()->toDateString()]))['totals'];
            $previous = ['collected' => $prev['collected'], 'tips' => $prev['tips'], 'count' => $prev['count']];
        }
        $all = $f->with(['status' => 'all']);
        $active = $this->query->build($all)->where('isarchive', 0)->count();
        $archived = $this->query->build($all)->where('isarchive', 1)->count();

        return [
            'totals' => $totals,
            'previous' => $previous,
            'chart' => $this->series($points, $f->from, $f->to),
            'counts' => ['active' => $active, 'archived' => $archived, 'all' => $active + $archived],
        ];
    }

    /** @return array{totals: array<string, float|int>, points: list<array<string, mixed>>} */
    public function kpis(PaymentFilters $f): array
    {
        $rows = $this->query->build($f)->get();
        $this->settings->warm($rows->pluck('artist_id'));
        $t = ['count' => $rows->count(), 'price' => 0.0, 'collected' => 0.0, 'tips' => 0.0, 'ccFees' => 0.0, 'tipCcFees' => 0.0, 'shop' => 0.0, 'artist' => 0.0, 'due' => 0.0, 'ccDue' => 0.0, 'artistNet' => 0.0];
        $points = [];
        foreach ($rows as $r) {
            /** @var PaymentModel $r */
            $d = $this->math->derive($r, $this->settings->fees($r->artist_id ? (int) $r->artist_id : null));
            $t['price'] += $d->price;
            $t['collected'] += $d->paid;
            $t['tips'] += $d->tips;
            $t['ccFees'] += $d->ccFeesTotal;
            $t['tipCcFees'] += $d->tipCcFees;
            $t['shop'] += $d->shopAmount;
            $t['artist'] += $d->artistAmount;
            $t['due'] += $d->due;
            $t['ccDue'] += $d->ccFeesPending + $d->tipFeePending;
            $t['artistNet'] += $d->artistNet;
            $day = DepositLog::day($r->date);
            if ($day !== '') {
                $points[] = ['date' => $day, 'collected' => $d->paid, 'shop' => $d->shopAmount, 'artist' => $d->artistAmount, 'tips' => $d->tips];
            }
        }
        foreach ($t as $k => $v) {
            $t[$k] = $k === 'count' ? $v : Money::round((float) $v);
        }
        $t['fees'] = Money::round($t['ccFees'] + $t['tipCcFees']);

        return ['totals' => $t, 'points' => $points];
    }

    /**
     * Daily buckets for ≤ 62 days, otherwise monthly; gaps are zero.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{granularity: string, points: list<array<string, mixed>>}
     */
    public function series(array $rows, ?string $from, ?string $to): array
    {
        $dates = array_column($rows, 'date');
        sort($dates);
        $start = $from ?? ($dates[0] ?? null);
        $end = $to ?? ($dates[count($dates) - 1] ?? null);
        if (! $start || ! $end) {
            return ['granularity' => 'month', 'points' => []];
        }
        $s = CarbonImmutable::parse($start);
        $e = CarbonImmutable::parse($end);
        $daily = $s->diffInDays($e, false) <= 62;
        $key = fn (string $d): string => $daily ? $d : substr($d, 0, 7);
        $zero = ['collected' => 0.0, 'shop' => 0.0, 'artist' => 0.0, 'tips' => 0.0];
        $buckets = [];
        $cursor = $daily ? $s : $s->startOfMonth();
        for ($guard = 0; $cursor <= $e && $guard < 400; $guard++) {
            $buckets[$key($cursor->toDateString())] = $zero;
            $cursor = $daily ? $cursor->addDay() : $cursor->addMonth();
        }
        foreach ($rows as $r) {
            $k = $key($r['date']);
            $b = $buckets[$k] ?? $zero;
            foreach (['collected', 'shop', 'artist', 'tips'] as $f) {
                $b[$f] += $r[$f];
            }
            $buckets[$k] = $b;
        }
        ksort($buckets);
        $points = [];
        foreach ($buckets as $bucket => $v) {
            $points[] = ['bucket' => (string) $bucket] + array_map(fn ($n): float => Money::round((float) $n), $v);
        }

        return ['granularity' => $daily ? 'day' : 'month', 'points' => $points];
    }
}
