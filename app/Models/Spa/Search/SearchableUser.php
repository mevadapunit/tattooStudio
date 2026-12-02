<?php

declare(strict_types=1);

namespace App\Models\Spa\Search;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;

/**
 * Artists, sales and customers (walk-ins included) in the global search index.
 * `artist_ids` lists the artists a customer is linked to (conversions, bookings, quotes,
 * created by), so panel scoping is a Meilisearch filter.
 */
final class SearchableUser extends User
{
    use Searchable;

    protected $table = 'users';

    public const TYPES = ['artist', 'sales', 'customer'];

    public function searchableAs(): string
    {
        return config('scout.prefix').'spa_users';
    }

    public function shouldBeSearchable(): bool
    {
        return in_array($this->type, self::TYPES, true);
    }

    /** @param Builder<SearchableUser> $query */
    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->whereIn('type', self::TYPES);
    }

    /** @return array<string, mixed> */
    public function toSearchableArray(): array
    {
        return [
            'id' => (int) $this->id,
            'ref' => (string) $this->id,
            'name' => (string) $this->name,
            'email' => (string) $this->email,
            'username' => (string) $this->username,
            'phone' => (string) $this->phone,
            'phone_digits' => preg_replace('/\D/', '', (string) $this->phone),
            'shop_name' => $this->type === 'artist' ? $this->shopName() : null,
            'type' => (string) $this->type,
            'walkin' => (int) $this->walkin === 1,
            'created_by' => $this->created_by !== null ? (int) $this->created_by : null,
            'artist_ids' => $this->type === 'customer' ? $this->linkedArtistIds() : [],
            'created_at' => $this->created_at?->getTimestamp(),
        ];
    }

    /** @return list<int> */
    private function linkedArtistIds(): array
    {
        $ids = DB::table('customer_conversions')->where('user_id', $this->id)->pluck('artist_id')
            ->merge(DB::table('appointments')->where('user_id', $this->id)->pluck('artist_id'))
            ->merge(DB::table('quotes')->where('user_id', $this->id)->pluck('artist_id'));
        if ($this->created_by) {
            $ids->push($this->created_by);
        }

        return $ids->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();
    }

    private function shopName(): ?string
    {
        $name = DB::table('artist_data')->where('artist_id', $this->id)->value('shop_name');

        return $name !== null ? (string) $name : null;
    }
}
