<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Support\Mailable;
use App\Domain\Money\Support\ShopClock;
use App\Models\Appointment;
use App\Models\CustomerConversion;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Customers an artist may bill (converted, quoted, booked or created by them) + quick-add walk-ins. */
final class CustomerDirectory
{
    public function __construct(private readonly ShopClock $clock) {}

    /** @return Builder<User> */
    public function forArtist(int $artistId): Builder
    {
        return User::query()->where('type', 'customer')->where(function (Builder $w) use ($artistId): void {
            $w->whereIn('id', CustomerConversion::query()->where('artist_id', $artistId)->select('user_id'))
                ->orWhereIn('id', Quote::query()->where('artist_id', $artistId)->select('user_id'))
                ->orWhereIn('id', Appointment::query()->where('artist_id', $artistId)->select('user_id'))
                ->orWhere('created_by', $artistId);
        });
    }

    /** @return list<array<string, mixed>> */
    public function search(int $artistId, ?string $q, ?int $id = null): array
    {
        $digits = $q ? preg_replace('/\D/', '', $q) : '';

        return $this->forArtist($artistId)
            ->when($id, fn (Builder $b, int $i) => $b->whereKey($i))
            ->when($q, fn (Builder $b) => $b->where(function (Builder $w) use ($q, $digits): void {
                $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', '%'.($digits ?: $q).'%');
            }))
            ->orderByDesc('updated_at')->limit(20)
            ->get(['id', 'name', 'email', 'phone', 'walkin'])
            ->map(fn (User $u): array => ['id' => (int) $u->id, 'name' => (string) $u->name, 'email' => Mailable::display($u->email), 'phone' => $u->phone, 'walkIn' => (int) $u->walkin === 1])
            ->all();
    }

    public function isConverted(int $artistId, int $customerId): bool
    {
        return CustomerConversion::query()->where('artist_id', $artistId)->where('user_id', $customerId)->exists();
    }

    public function convert(int $artistId, int $customerId): void
    {
        if (! $this->isConverted($artistId, $customerId)) {
            CustomerConversion::query()->create(['artist_id' => $artistId, 'user_id' => $customerId]);
        }
    }

    /**
     * Quick-add a walk-in customer, or attach the existing customer with that email.
     *
     * @return array<string, mixed>
     */
    public function createWalkIn(int $artistId, string $name, ?string $email, ?string $phone): array
    {
        $email = $email ? strtolower(trim($email)) : null;
        if ($email) {
            $existing = User::query()->where('email', $email)->first();
            if ($existing) {
                if ($existing->type !== 'customer') {
                    throw MoneyFailure::invalid('That email belongs to another account.', ['email' => 'Email already in use']);
                }
                $this->convert($artistId, (int) $existing->id);

                return ['id' => (int) $existing->id, 'name' => $existing->name, 'email' => $email, 'phone' => $existing->phone, 'walkIn' => (int) $existing->walkin === 1, 'existing' => true];
            }
        }
        $handle = strtolower(Str::random(10));
        $user = new User;
        $user->forceFill([
            'name' => $name,
            'username' => 'walkin_'.$handle,
            'email' => $email ?? "walkin-{$handle}@".Mailable::NO_EMAIL_DOMAIN,
            'phone' => $phone ? preg_replace('/[^\d+]/', '', $phone) : null,
            'password' => Hash::make(Str::random(32)),
            'type' => 'customer',
            'status' => 1,
            'walkin' => 1,
            'created_by' => $artistId,
            'from_type' => 'walk_in_payment',
            'coverted_date' => $this->clock->today(),
        ])->save();
        $this->convert($artistId, (int) $user->id);

        return ['id' => (int) $user->id, 'name' => $user->name, 'email' => $email, 'phone' => $user->phone, 'walkIn' => true, 'existing' => false];
    }
}
