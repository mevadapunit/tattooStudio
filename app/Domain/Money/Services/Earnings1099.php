<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\DTOs\LogEntry;
use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Money;
use App\Domain\Money\Support\MoneyContext;
use App\Domain\Money\Support\ShopClock;
use App\Models\PaymentModel;

/**
 * 1099 earnings per artist for a year. One fee function for everything: card fees use the
 * artist's own setting, tips go 100% to the artist, archived payments still count.
 */
final class Earnings1099
{
    public function __construct(
        private readonly MoneyContext $ctx,
        private readonly PaymentMath $math,
        private readonly ArtistSettings $settings,
        private readonly ShopClock $clock,
    ) {}

    /** @return array{rows: list<array<string, mixed>>, totals: array<string, float|int>, details: array<int, list<array<string, mixed>>>} */
    public function for(int $year, ?int $artistId): array
    {
        $q = PaymentModel::query()->whereNotNull('artist_id')->whereBetween('date', ["{$year}-01-01", "{$year}-12-31 23:59:59"])->orderBy('date')->orderBy('id');
        $payments = $this->ctx->scope($q, 'artist_id', $artistId)->get();
        $this->settings->warm($payments->pluck('artist_id'));

        $rows = [];
        $details = [];
        foreach ($payments->groupBy('artist_id') as $aid => $ps) {
            $s = $this->settings->for((int) $aid);
            if (! $s) {
                continue;
            }
            $r = ['artistId' => $s->artistId, 'artistName' => $s->name, 'artistEmail' => $s->email, 'shopName' => $s->shopName, 'shopPercentage' => $s->fees->shopPercentage, 'ccFeesPercentage' => $s->fees->ccFeesPercentage,
                'totalJobs' => 0, 'totalPaid' => 0.0, 'grossArtist' => 0.0, 'cardGross' => 0.0, 'nonCardGross' => 0.0, 'tips' => 0.0, 'tipCcFees' => 0.0, 'ccFees' => 0.0, 'totalFees' => 0.0, 'net' => 0.0, 'pending' => false, 'paymentIds' => []];
            $list = [];
            foreach ($ps as $p) {
                $d = $this->math->derive($p, $s->fees);
                $share = $this->math->split($d->cardGross + $d->nonCardGross, $s->fees->shopPercentage)['artist'];
                $r['totalJobs']++;
                $r['cardGross'] += $d->cardGross;
                $r['nonCardGross'] += $d->nonCardGross;
                $r['tips'] += $d->tips;
                $r['tipCcFees'] += $d->tipCcFees;
                $r['ccFees'] += $d->ccFeesTotal;
                $r['grossArtist'] += $share + $d->tips;
                $r['pending'] = $r['pending'] || $d->hasPendingCard;
                $r['paymentIds'][] = (int) $p->id;
                $methods = array_map(fn (LogEntry $e): string => PaymentMethod::labelFor($e->method).' $'.number_format($e->amount, 2), $d->log);
                if ($d->tips > 0) {
                    $methods[] = PaymentMethod::labelFor($p->tip_payment_method).' $'.number_format($d->tips, 2).' (tip)';
                }
                $list[] = [
                    'id' => (int) $p->id,
                    'date' => DepositLog::day($p->date),
                    'customer' => mb_substr((string) ($p->customers_name ?: 'Customer'), 0, 24),
                    'design' => mb_substr((string) $p->design, 0, 24),
                    'total' => Money::round($d->cardGross + $d->nonCardGross + $d->tips),
                    'card' => $d->cardGross,
                    'nonCard' => $d->nonCardGross,
                    'tips' => $d->tips,
                    'artistShare' => $share,
                    'methods' => implode(', ', $methods),
                    'ccFees' => $d->ccFeesTotal,
                    'tipCcFees' => $d->tipCcFees,
                ];
            }
            foreach (['cardGross', 'nonCardGross', 'tips', 'tipCcFees', 'ccFees', 'grossArtist'] as $k) {
                $r[$k] = Money::round($r[$k]);
            }
            $r['totalPaid'] = Money::round($r['cardGross'] + $r['nonCardGross'] + $r['tips']);
            $r['totalFees'] = Money::round($r['ccFees'] + $r['tipCcFees']);
            $r['net'] = Money::round($r['grossArtist'] - $r['totalFees']);
            $rows[] = $r;
            $details[$s->artistId] = $list;
        }
        usort($rows, fn (array $a, array $b): int => strcasecmp($a['artistName'], $b['artistName']));
        $totals = ['totalJobs' => array_sum(array_column($rows, 'totalJobs'))];
        foreach (['totalPaid', 'grossArtist', 'cardGross', 'nonCardGross', 'tips', 'tipCcFees', 'ccFees', 'totalFees', 'net'] as $k) {
            $totals[$k] = Money::round(array_sum(array_column($rows, $k)));
        }

        return ['rows' => $rows, 'totals' => $totals, 'details' => $details];
    }

    /** @return list<int> newest first, always including this year */
    public function years(): array
    {
        $q = PaymentModel::query()->whereNotNull('date')->selectRaw('DISTINCT YEAR(date) as y');
        $years = $this->ctx->scope($q, 'artist_id')->pluck('y')->filter()->map(fn ($y): int => (int) $y)->all();
        $current = (int) substr($this->clock->today(), 0, 4);
        $years[] = $current;
        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    /** Empty row for an artist with no payments that year. */
    public function emptyRow(int $artistId): array
    {
        $s = $this->settings->for($artistId);

        return ['artistId' => $artistId, 'artistName' => $s?->name ?? 'Artist', 'artistEmail' => $s?->email ?? '', 'shopName' => $s?->shopName, 'shopPercentage' => $s?->fees->shopPercentage ?? 0, 'ccFeesPercentage' => $s?->fees->ccFeesPercentage ?? 0,
            'totalJobs' => 0, 'totalPaid' => 0, 'grossArtist' => 0, 'cardGross' => 0, 'nonCardGross' => 0, 'tips' => 0, 'tipCcFees' => 0, 'ccFees' => 0, 'totalFees' => 0, 'net' => 0, 'pending' => false, 'paymentIds' => []];
    }
}
