<?php

declare(strict_types=1);

namespace App\Models\Spa\Search;

use App\Models\PaymentModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;

/** Payments (invoices) in the global search index: customer, design, appointment code, method. */
final class SearchablePayment extends PaymentModel
{
    use Searchable;

    protected $table = 'payments';

    public function searchableAs(): string
    {
        return config('scout.prefix').'spa_payments';
    }

    /** @param Builder<SearchablePayment> $query */
    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query;
    }

    /** @return array<string, mixed> */
    public function toSearchableArray(): array
    {
        $customer = $this->customer_id ? DB::table('users')->where('id', $this->customer_id)->first(['email', 'phone']) : null;

        return [
            'id' => (int) $this->id,
            'ref' => (string) $this->id,
            'customer_name' => (string) $this->customers_name,
            'customer_email' => (string) ($customer->email ?? ''),
            'customer_phone' => preg_replace('/\D/', '', (string) ($customer->phone ?? '')),
            'design' => (string) $this->design,
            'appointment_identifier' => (string) ($this->appointment_id ? DB::table('appointments')->where('id', $this->appointment_id)->value('appointment_identifier') : ''),
            'payment_method' => is_array($this->payment_method) ? implode(' ', $this->payment_method) : (string) $this->payment_method,
            'artist_id' => (int) $this->artist_id,
            'customer_id' => $this->customer_id !== null ? (int) $this->customer_id : null,
            'date' => $this->date ? strtotime((string) $this->date) : null,
        ];
    }
}
