<?php

declare(strict_types=1);

namespace App\Domain\People\Queries;

use App\Domain\People\Enums\CustomerListType;
use App\Domain\Spa\Enums\PanelRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Which customers a panel user may see, plus the shared search and type filters.
 *
 *  - Admin › Customers (`adminScope`): admin sees everyone; sales sees customers they created, that
 *    their artists created, or that their artists converted.
 *  - Studio › Customers (`studioScope` / `convertedScope`): customers who quoted, booked, were
 *    created by or converted by the viewer's artists; "Customers" = converted ones only.
 */
final class CustomerQuery
{
    /** SQL for "walk-in" (staff-added at the counter, or created from a walk-in form). */
    public const WALK_IN_FROM_TYPE = 'walkin-customer';

    public const WALK_IN_SQL = "(users.walkin = 1 OR users.from_type = 'walkin-customer')";

    public function base(): Builder
    {
        return User::query()->where('users.type', 'customer');
    }

    public function adminScope(User $viewer, PanelRole $role): Builder
    {
        $query = $this->base();

        return match ($role) {
            PanelRole::Admin => $query,
            PanelRole::Sales => $query->where(function (Builder $w) use ($viewer): void {
                $artists = fn ($s) => $s->select('id')->from('users')->where('type', 'artist')->where('created_by', $viewer->id);
                $w->where('users.created_by', $viewer->id)
                    ->orWhereIn('users.created_by', $artists)
                    ->orWhereIn('users.id', fn ($s) => $s->select('user_id')->from('customer_conversions')->whereIn('artist_id', $artists));
            }),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /** @param Collection<int, int>|null $artistIds null = every artist (admin) */
    public function studioScope(User $viewer, PanelRole $role, ?Collection $artistIds): Builder
    {
        $query = $this->base();
        if ($artistIds === null) {
            return $query;
        }
        $ids = $artistIds->all() ?: [0];
        $creators = $role === PanelRole::Sales ? [...$ids, (int) $viewer->id] : $ids;

        return $query->where(function (Builder $w) use ($ids, $creators): void {
            $w->whereIn('users.id', fn ($s) => $s->select('user_id')->from('quotes')->whereIn('artist_id', $ids)->whereNotNull('user_id'))
                ->orWhereIn('users.id', fn ($s) => $s->select('user_id')->from('appointments')->whereIn('artist_id', $ids)->whereNotNull('user_id'))
                ->orWhereIn('users.created_by', $creators)
                ->orWhereIn('users.id', fn ($s) => $s->select('user_id')->from('customer_conversions')->whereIn('artist_id', $ids));
        });
    }

    /** @param Collection<int, int>|null $artistIds */
    public function convertedScope(User $viewer, PanelRole $role, ?Collection $artistIds): Builder
    {
        $query = $this->base();
        if ($artistIds === null) {
            return $query;
        }
        $ids = $artistIds->all() ?: [0];

        return $query->where(function (Builder $w) use ($ids, $role, $viewer): void {
            $w->whereIn('users.id', fn ($s) => $s->select('user_id')->from('customer_conversions')->whereIn('artist_id', $ids));
            if ($role === PanelRole::Sales) {
                $w->orWhereIn('users.created_by', [...$ids, (int) $viewer->id]);
            }
        });
    }

    /** Name / email / username / phone digits; a bare number (or "#123") also matches the id. */
    public function search(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $digits = preg_replace('/\D/', '', $term) ?? '';
        $id = preg_match('/^#?\d{1,9}$/', $term) ? (int) ltrim($term, '#') : null;

        return $query->where(function (Builder $w) use ($term, $digits, $id): void {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $w->where('users.name', 'like', $like)
                ->orWhere('users.email', 'like', $like)
                ->orWhere('users.username', 'like', $like);
            if (strlen($digits) >= 3) {
                $w->orWhereRaw("REGEXP_REPLACE(COALESCE(users.phone, ''), '[^0-9]', '') LIKE ?", ['%'.$digits.'%']);
            }
            if ($id !== null) {
                $w->orWhere('users.id', $id);
            }
        });
    }

    public function ofType(Builder $query, CustomerListType $type): Builder
    {
        return match ($type) {
            CustomerListType::WalkIn => $query->whereRaw(self::WALK_IN_SQL),
            CustomerListType::Registered => $query->whereRaw("COALESCE(users.walkin, 0) <> 1 AND COALESCE(users.from_type, '') <> 'walkin-customer'"),
            CustomerListType::All => $query,
        };
    }

    /** @return array{all: int, walkin: int, registered: int} */
    public function counts(Builder $scope): array
    {
        $row = (clone $scope)->toBase()->selectRaw('COUNT(*) AS total, SUM(CASE WHEN '.self::WALK_IN_SQL.' THEN 1 ELSE 0 END) AS walkin')->first();
        $all = (int) ($row->total ?? 0);
        $walkin = (int) ($row->walkin ?? 0);

        return ['all' => $all, 'walkin' => $walkin, 'registered' => $all - $walkin];
    }

    /**
     * Artist filter options for viewers who see several artists.
     *
     * @param  Collection<int, int>|null  $artistIds  null = every artist
     * @return list<array{id: int, name: string}>
     */
    public function artistOptions(?Collection $artistIds): array
    {
        return User::query()->where('type', 'artist')
            ->when($artistIds !== null, fn ($q) => $q->whereIn('id', $artistIds->all() ?: [0]))
            ->orderBy('name')->limit(500)->get(['id', 'name'])
            ->map(fn (User $a): array => ['id' => (int) $a->id, 'name' => (string) $a->name])->all();
    }
}
