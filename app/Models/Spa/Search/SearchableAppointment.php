<?php

declare(strict_types=1);

namespace App\Models\Spa\Search;

use App\Models\Appointment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;

/** Appointments in the global search index: code, design, placement and the customer's details. */
final class SearchableAppointment extends Appointment
{
    use Searchable;

    protected $table = 'appointments';

    public function searchableAs(): string
    {
        return config('scout.prefix').'spa_appointments';
    }

    /** @param Builder<SearchableAppointment> $query */
    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query;
    }

    /** @return array<string, mixed> */
    public function toSearchableArray(): array
    {
        $customer = $this->user_id ? DB::table('users')->where('id', $this->user_id)->first(['name', 'email', 'phone']) : null;
        $quote = $this->quote_id ? DB::table('quotes')->where('id', $this->quote_id)->first(['placement', 'front_back_view']) : null;

        return [
            'id' => (int) $this->id,
            'ref' => (string) $this->id,
            'identifier' => (string) $this->appointment_identifier,
            'design_name' => (string) $this->design_name,
            'placement' => (string) ($quote->placement ?? ''),
            'view' => (string) ($quote->front_back_view ?? ''),
            'customer_name' => (string) ($customer->name ?? ''),
            'customer_email' => (string) ($customer->email ?? ''),
            'customer_phone' => preg_replace('/\D/', '', (string) ($customer->phone ?? '')),
            'artist_name' => (string) DB::table('users')->where('id', $this->artist_id)->value('name'),
            'artist_id' => (int) $this->artist_id,
            'customer_id' => $this->user_id !== null ? (int) $this->user_id : null,
            'start_at' => $this->start_datetime ? strtotime((string) $this->start_datetime) : null,
        ];
    }
}
