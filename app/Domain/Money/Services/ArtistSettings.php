<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\DTOs\ArtistMoneySettings;
use App\Domain\Money\DTOs\FeeSettings;
use App\Domain\Money\Enums\CcFeeMode;
use App\Domain\Money\Enums\PaymentMethod;
use App\Models\ArtistData;
use App\Models\User;
use App\Spa\SpaSession;

/** Loads an artist's money profile (artist_data) once per request. */
final class ArtistSettings
{
    /** @var array<int, ArtistMoneySettings|null> */
    private array $cache = [];

    public function for(?int $artistId): ?ArtistMoneySettings
    {
        if (! $artistId) {
            return null;
        }
        if (array_key_exists($artistId, $this->cache)) {
            return $this->cache[$artistId];
        }
        $user = User::query()->find($artistId);
        if (! $user) {
            return $this->cache[$artistId] = null;
        }
        $data = ArtistData::query()->where('artist_id', $artistId)->first();

        return $this->cache[$artistId] = $this->build($user, $data);
    }

    public function fees(?int $artistId): FeeSettings
    {
        return $this->for($artistId)?->fees ?? FeeSettings::fallback();
    }

    /** @param iterable<int|null> $ids */
    public function warm(iterable $ids): void
    {
        $missing = collect($ids)->filter()->map(fn ($id): int => (int) $id)->unique()->reject(fn (int $id): bool => array_key_exists($id, $this->cache))->values();
        if ($missing->isEmpty()) {
            return;
        }
        $users = User::query()->whereIn('id', $missing)->get()->keyBy('id');
        $data = ArtistData::query()->whereIn('artist_id', $missing)->get()->keyBy('artist_id');
        foreach ($missing as $id) {
            $this->cache[$id] = isset($users[$id]) ? $this->build($users[$id], $data[$id] ?? null) : null;
        }
    }

    private function build(User $a, ?ArtistData $d): ArtistMoneySettings
    {
        $methods = collect(explode(',', (string) ($d?->payment_method ?: 'Cash')))
            ->map(fn (string $m): string => PaymentMethod::key(str_ireplace('credit card', 'cc', $m)))
            ->filter()->unique()->values()->all();

        // Legacy rule: add city / state / zip / country only when the address doesn't contain them yet.
        $full = implode(', ', array_filter([$a->address, $a->address2]));
        foreach ([$a->city, $a->state, $a->zipcode, $a->country] as $part) {
            if ($part && ! str_contains(strtolower($full), strtolower((string) $part))) {
                $full = $full !== '' ? "{$full}, {$part}" : (string) $part;
            }
        }

        return new ArtistMoneySettings(
            artistId: (int) $a->id,
            name: (string) $a->name,
            email: (string) $a->email,
            paymentMethods: $methods !== [] ? $methods : ['cash'],
            fees: new FeeSettings(
                $d ? (float) $d->shop_percentage : 40.0,
                CcFeeMode::fromColumn($d?->cc_fees),
                $d && $d->cc_fees_percentage !== null ? (float) $d->cc_fees_percentage : 0.0,
            ),
            shopName: $d?->shop_name ?: null,
            shopEmail: $d?->shop_email ?: null,
            address: ($d?->shop_address ?: $full) ?: null,
            avatarUrl: SpaSession::avatarUrl($a),
        );
    }
}
