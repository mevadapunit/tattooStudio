<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\DTOs\LogEntry;
use App\Domain\Money\DTOs\PaymentFilters;
use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Queries\PaymentQuery;
use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Money;
use App\Domain\Money\Support\MoneyContext;
use App\Models\PaymentModel;
use Illuminate\Support\Collection;

/** The printable payment report and CC-due report (same filters as the ledger; archived included). */
final class PaymentReports
{
    public function __construct(
        private readonly PaymentQuery $query,
        private readonly PaymentMath $math,
        private readonly ArtistSettings $settings,
        private readonly PaymentPresenter $present,
        private readonly MoneyContext $ctx,
    ) {}

    /** @return array<string, mixed> */
    public function payments(PaymentFilters $f): array
    {
        $payments = $this->load($f);
        $places = $this->present->placements($payments->pluck('placement'));
        $rows = $payments->map(function (PaymentModel $p) use ($places): array {
            $s = $this->settings->for($p->artist_id ? (int) $p->artist_id : null);
            $d = $this->math->derive($p, $this->settings->fees($p->artist_id ? (int) $p->artist_id : null));
            $card = array_filter($d->log, fn (LogEntry $e): bool => PaymentMethod::isCard($e->method));

            return [
                'id' => (int) $p->id,
                'date' => DepositLog::day($p->date),
                'design' => $p->design,
                'placement' => $this->present->placementTitle($places, $p->placement),
                'customer' => $p->customers_name ?: 'Customer',
                'artist' => $s?->name,
                'price' => $d->price,
                'paid' => $d->paid,
                'tips' => $d->tips,
                'tipMethod' => $p->tip_payment_method,
                'tipCcFees' => $d->tipFeePending,
                'ccFees' => $d->ccFeesPending,
                'methods' => $this->present->methods($p),
                'amount' => $d->paid,
                'reimbursed' => $card ? ! collect($card)->contains(fn (LogEntry $e) => ! $e->reimbursed) : null,
                'shop' => $d->shopAmount,
                'artistShare' => $d->artistAmount,
                'dueArtist' => $d->dueArtist,
                'due' => $d->due,
                'isArchived' => (int) $p->isarchive === 1,
                'pending' => $d->hasPendingCard,
            ];
        })->values()->all();

        return [
            'artist' => $this->header($f),
            'range' => ['from' => $f->from, 'to' => $f->to],
            'rows' => $rows,
            'totals' => $this->sum($rows, ['price', 'paid', 'tips', 'tipCcFees', 'ccFees', 'amount', 'shop', 'artistShare', 'dueArtist', 'due']),
            'pendingIds' => array_values(array_map(fn (array $r): int => $r['id'], array_filter($rows, fn (array $r): bool => $r['pending']))),
            'generatedAt' => now()->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    public function ccDue(PaymentFilters $f): array
    {
        $rows = [];
        foreach ($this->load($f) as $p) {
            $aid = $p->artist_id ? (int) $p->artist_id : null;
            $fees = $this->settings->fees($aid);
            $d = $this->math->derive($p, $fees);
            $entries = [];
            foreach ($d->log as $e) {
                if (PaymentMethod::isCard($e->method) && ! $e->reimbursed && ! $e->synthetic) {
                    $split = $this->math->split($e->amount, $fees->shopPercentage);
                    $entries[] = ['index' => $e->index, 'date' => $e->date, 'method' => $e->method, 'amount' => $e->amount, 'shop' => $split['shop'], 'artist' => $split['artist']];
                }
            }
            if ($entries === [] && ! $d->cardTipPending) {
                continue;
            }
            $artistPart = array_sum(array_column($entries, 'artist'));
            $rows[] = [
                'id' => (int) $p->id,
                'design' => $p->design,
                'customer' => $p->customers_name ?: 'Customer',
                'artist' => $this->settings->for($aid)?->name,
                'price' => $d->price,
                'paid' => $d->paid,
                'tips' => $d->tips,
                'tipMethod' => $p->tip_payment_method,
                'tipCcFees' => $d->tipFeePending,
                'ccFees' => $d->ccFeesPending,
                'entries' => $entries,
                'amount' => Money::round(array_sum(array_column($entries, 'amount'))),
                'shop' => Money::round(array_sum(array_column($entries, 'shop'))),
                'artistShare' => Money::round($artistPart),
                // What the shop still owes the artist for card money: their share of unreimbursed card
                // entries (+ card tips) minus the card fees they bear.
                'dueArtist' => Money::round($artistPart + ($d->cardTipPending ? $d->tips : 0) - $d->ccFeesPending - $d->tipFeePending),
            ];
        }

        return [
            'artist' => $this->header($f),
            'range' => ['from' => $f->from, 'to' => $f->to],
            'rows' => $rows,
            'totals' => $this->sum($rows, ['price', 'paid', 'tips', 'tipCcFees', 'ccFees', 'amount', 'shop', 'artistShare', 'dueArtist']),
            'pendingIds' => array_column($rows, 'id'),
            'generatedAt' => now()->toIso8601String(),
        ];
    }

    /** @return Collection<int, PaymentModel> */
    private function load(PaymentFilters $f)
    {
        $rows = $this->query->build($f->with(['balance' => 'all']))->orderBy('date')->orderBy('id')->limit(3000)->get();
        $this->settings->warm($rows->pluck('artist_id'));

        return $rows;
    }

    /** The report header when it covers one artist. */
    public function header(PaymentFilters $f): ?array
    {
        $ids = $this->ctx->artistIds($f->artistId);
        if ($ids === null || $ids->count() !== 1) {
            return null;
        }
        $s = $this->settings->for((int) $ids->first());

        return $s ? [
            'id' => $s->artistId, 'name' => $s->name, 'email' => $s->email, 'shopName' => $s->shopName, 'address' => $s->address,
            'shopPercentage' => $s->fees->shopPercentage, 'ccFees' => $s->fees->ccFees?->value, 'ccFeesPercentage' => $s->fees->ccFeesPercentage,
        ] : null;
    }

    /** @param list<array<string, mixed>> $rows @param list<string> $keys @return array<string, float> */
    private function sum(array $rows, array $keys): array
    {
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = Money::round(array_sum(array_column($rows, $k)));
        }

        return $out;
    }
}
