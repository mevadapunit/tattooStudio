<?php

declare(strict_types=1);

namespace App\Domain\Customer\Queries;

use App\Domain\Customer\Enums\AppointmentStatus as S;
use App\Domain\Customer\Support\ShopTime;
use App\Models\Appointment;
use Illuminate\Database\Eloquent\Builder;

/** My appointments: tabs (all / upcoming / action / past / cancelled), date range, design, search. */
final class AppointmentListQuery
{
    public const TABS = ['all', 'upcoming', 'action', 'past', 'cancelled'];

    /**
     * @param  array{status?: ?string, from?: ?string, to?: ?string, design?: ?string, q?: ?string}  $f
     * @return Builder<Appointment>
     */
    public function build(int $customerId, array $f): Builder
    {
        $now = ShopTime::now()->format('Y-m-d H:i:s');
        $open = fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereNull('appointment_status')->orWhereNotIn('appointment_status', S::CLOSED));

        return Appointment::query()
            ->with(['artist.artistData', 'quote'])
            ->where('user_id', $customerId)
            ->where('isarchive', 0)
            ->when(($f['status'] ?? 'all') === 'upcoming', fn (Builder $q) => $open($q->where('start_datetime', '>=', $now)))
            ->when(($f['status'] ?? 'all') === 'action', fn (Builder $q) => $q->whereIn('appointment_status', S::ACTION))
            ->when(($f['status'] ?? 'all') === 'past', fn (Builder $q) => $open($q->where('start_datetime', '<', $now)))
            ->when(($f['status'] ?? 'all') === 'cancelled', fn (Builder $q) => $q->whereIn('appointment_status', S::CLOSED))
            // Date range: appointments overlapping [from, to] (shop days).
            ->when($f['from'] ?? null, fn (Builder $q, string $d) => $q->where(fn (Builder $w) => $w->where('end_datetime', '>=', "{$d} 00:00:00")
                ->orWhere(fn (Builder $x) => $x->whereNull('end_datetime')->where('start_datetime', '>=', "{$d} 00:00:00"))))
            ->when($f['to'] ?? null, fn (Builder $q, string $d) => $q->where('start_datetime', '<=', "{$d} 23:59:59"))
            ->when($f['design'] ?? null, fn (Builder $q, string $d) => $q->where('design_name', 'like', '%'.addcslashes($d, '%_').'%'))
            ->when($f['q'] ?? null, function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_').'%';
                $q->where(fn (Builder $w) => $w->where('design_name', 'like', $like)
                    ->orWhere('appointment_identifier', 'like', '%'.addcslashes(ltrim($term, '#'), '%_').'%')
                    ->orWhereHas('artist', fn (Builder $a) => $a->where('name', 'like', $like)));
            });
    }

    /** @return array<string, int> */
    public function counts(int $customerId): array
    {
        return collect(self::TABS)->mapWithKeys(fn (string $t): array => [$t => $this->build($customerId, ['status' => $t])->count()])->all();
    }

    /** @return list<string> */
    public function designs(int $customerId): array
    {
        return Appointment::where('user_id', $customerId)->where('isarchive', 0)->whereNotNull('design_name')->distinct()->orderBy('design_name')->limit(200)
            ->pluck('design_name')->map(fn ($d) => trim((string) $d))->filter()->unique()->values()->all();
    }
}
