<?php

declare(strict_types=1);

namespace App\Models\Spa\Search;

use App\Models\Quote;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;

/** Quotes in the global search index: design, booking code, placement and the customer's details. */
final class SearchableQuote extends Quote
{
    use Searchable;

    protected $table = 'quotes';

    public function searchableAs(): string
    {
        return config('scout.prefix').'spa_quotes';
    }

    /** @param Builder<SearchableQuote> $query */
    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query;
    }

    /** @return array<string, mixed> */
    public function toSearchableArray(): array
    {
        $customer = $this->user_id ? DB::table('users')->where('id', $this->user_id)->first(['name', 'email', 'phone']) : null;

        return [
            'id' => (int) $this->id,
            'ref' => (string) $this->id,
            'design_name' => (string) $this->design_name,
            'booking_identifier' => (string) $this->booking_identifier,
            'placement' => (string) $this->placement,
            'view' => (string) $this->front_back_view,
            'customer_name' => (string) ($customer->name ?? ''),
            'customer_email' => (string) ($customer->email ?? ''),
            'customer_phone' => preg_replace('/\D/', '', (string) ($customer->phone ?? '')),
            'artist_name' => (string) DB::table('users')->where('id', $this->artist_id)->value('name'),
            'artist_id' => (int) $this->artist_id,
            'customer_id' => $this->user_id !== null ? (int) $this->user_id : null,
            'created_at' => $this->created_at?->getTimestamp(),
        ];
    }
}
