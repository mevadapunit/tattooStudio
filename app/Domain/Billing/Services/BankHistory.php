<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Support\SubscriptionPresenter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Every time an artist replaced the bank their plan is paid from (ach_update_history). */
final class BankHistory
{
    public function __construct(private readonly SubscriptionPresenter $present) {}

    /** @return list<array<string, mixed>> */
    public function forArtist(int $userId): array
    {
        if (! Schema::hasTable('ach_update_history')) {
            return [];
        }

        return DB::table('ach_update_history')->where('user_id', $userId)->orderByDesc('id')->limit(50)->get()
            ->map(fn (object $h): array => [
                'id' => (int) $h->id,
                'date' => $this->present->stamp($h->created_at),
                'from' => ['bankName' => $h->old_bank_name ?? null, 'last4' => $this->present->mask($h->old_account_number ?? null)],
                'to' => ['bankName' => $h->new_bank_name ?? null, 'last4' => $this->present->mask($h->new_account_number ?? null)],
                'status' => strtoupper((string) ($h->verification_status ?? 'pending')),
            ])->all();
    }
}
