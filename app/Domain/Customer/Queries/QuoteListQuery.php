<?php

declare(strict_types=1);

namespace App\Domain\Customer\Queries;

use App\Domain\Customer\Enums\QuoteStatus;
use App\Models\Quote;
use Illuminate\Database\Eloquent\Builder;

/** My quotes: status tab, requested date range, design and free-text search (reference `/customer/quotes`). */
final class QuoteListQuery
{
    /** @return Builder<Quote> */
    public function base(int $customerId): Builder
    {
        return Quote::query()->where('user_id', $customerId)->where('isarchive', 0)->where('quote_type', 0);
    }

    /**
     * @param  array{status?: ?string, from?: ?string, to?: ?string, design?: ?string, q?: ?string}  $f
     * @return Builder<Quote>
     */
    public function build(int $customerId, array $f): Builder
    {
        $statuses = QuoteStatus::forTab((string) ($f['status'] ?? 'all'));

        return $this->base($customerId)
            ->with(['artist.artistData'])
            ->when($statuses !== null, fn (Builder $q) => $this->whereStatus($q, $statuses))
            ->when($f['from'] ?? null, fn (Builder $q, string $d) => $q->where('created_at', '>=', "{$d} 00:00:00"))
            ->when($f['to'] ?? null, fn (Builder $q, string $d) => $q->where('created_at', '<=', "{$d} 23:59:59"))
            ->when($f['design'] ?? null, fn (Builder $q, string $d) => $q->where('design_name', 'like', '%'.addcslashes($d, '%_').'%'))
            ->when($f['q'] ?? null, function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_').'%';
                $q->where(fn (Builder $w) => $w->where('design_name', 'like', $like)->orWhereHas('artist', fn (Builder $a) => $a->where('name', 'like', $like)));
            });
    }

    /** @return array<string, int> */
    public function counts(int $customerId): array
    {
        $rows = $this->base($customerId)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $count = fn (?array $statuses): int => (int) $rows->filter(fn ($n, $s) => $statuses === null || in_array(QuoteStatus::fromColumn($s), $statuses, true))->sum();

        return [
            'all' => $count(null),
            'requested' => $count(QuoteStatus::forTab('requested')),
            'priced' => $count(QuoteStatus::forTab('priced')),
            'booked' => $count(QuoteStatus::forTab('booked')),
            'cancelled' => $count(QuoteStatus::forTab('cancelled')),
        ];
    }

    /** @return list<string> */
    public function designs(int $customerId): array
    {
        return $this->base($customerId)->whereNotNull('design_name')->distinct()->orderBy('design_name')->limit(200)
            ->pluck('design_name')->map(fn ($d) => trim((string) $d))->filter()->unique()->values()->all();
    }

    /** @param list<QuoteStatus> $statuses */
    private function whereStatus(Builder $q, array $statuses): void
    {
        $q->where(function (Builder $w) use ($statuses): void {
            $w->whereIn('status', QuoteStatus::columns($statuses));
            if (in_array(QuoteStatus::Requested, $statuses, true)) {
                $w->orWhereNull('status')->orWhere('status', '');
            }
        });
    }
}
