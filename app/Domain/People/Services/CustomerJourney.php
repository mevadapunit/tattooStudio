<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\Customer\Support\ShopTime;
use App\Domain\People\Queries\CustomerQuery;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A customer's history with the shop, oldest first: joined or walked in → consent signed →
 * became a customer (converted by an artist) → quotes → appointments → tattoos done.
 * `$artistIds` limits it to what the viewer may see (null = everything, for admins).
 */
final class CustomerJourney
{
    /** Most steps returned: how they came in plus the most recent ones. */
    private const MAX = 300;

    /** Steps within this many seconds of another one say nothing new. */
    private const NEAR = 120;

    /**
     * @param  Collection<int, int>|null  $artistIds
     * @return list<array<string, mixed>>
     */
    public function for(User $customer, ?Collection $artistIds = null): array
    {
        $scope = fn ($q, string $column = 'artist_id') => $artistIds === null ? $q : $q->whereIn($column, $artistIds->all() ?: [0]);
        $names = fn ($q) => $q->leftJoin('users as a', 'a.id', '=', 'x.artist_id');

        $walkIns = $scope($names(DB::table('quotes as x'))->where('x.user_id', $customer->id)->where('x.quote_type', 1), 'x.artist_id')
            ->orderBy('x.created_at')->limit(100)->get(['x.id', 'x.created_at', 'x.design_name', 'a.name as artist']);
        $quotes = $scope($names(DB::table('quotes as x'))->where('x.user_id', $customer->id)->where('x.quote_type', '<>', 1), 'x.artist_id')
            ->orderBy('x.created_at')->limit(100)->get(['x.id', 'x.created_at', 'x.design_name', 'a.name as artist']);
        $forms = $scope($names(DB::table('tatto_form as x'))->leftJoin('quotes as q', 'q.id', '=', 'x.quote_id')->where('x.user_id', $customer->id), 'x.artist_id')
            ->orderBy('x.id')->limit(100)->get(['x.id', 'x.todaysdate', 'q.design_name', 'a.name as artist']);
        $conversions = $scope($names(DB::table('customer_conversions as x'))->where('x.user_id', $customer->id), 'x.artist_id')
            ->orderBy('x.created_at')->get(['x.created_at', 'a.name as artist']);
        $appointments = $scope($names(DB::table('appointments as x'))->where('x.user_id', $customer->id), 'x.artist_id')
            ->orderBy('x.created_at')->limit(100)->get(['x.id', 'x.created_at', 'x.completed_at', 'x.design_name', 'a.name as artist']);

        $joined = ShopTime::parse($customer->created_at);
        $cameAsWalkIn = (string) $customer->walkin === '1' || $customer->from_type === 'walkin-customer';
        $firstWalkIn = ShopTime::parse($walkIns->first()?->created_at);
        $steps = [];

        if (! $cameAsWalkIn || $firstWalkIn === null || $joined === null || $firstWalkIn->diffInSeconds($joined, true) > self::NEAR) {
            $steps[] = $this->step('joined', $customer->created_at, $cameAsWalkIn ? 'Added as a walk-in' : ($customer->created_by ? 'Added by the studio' : 'Signed up'), $cameAsWalkIn ? null : 'Customer account created');
        }
        foreach ($walkIns as $w) {
            $steps[] = $this->step('walkin', $w->created_at, 'Walked in', $w->design_name ?: null, $w->artist);
        }
        foreach ($forms as $f) {
            $steps[] = $this->step('consent', $f->todaysdate, 'Consent form signed', $f->design_name ?: null, $f->artist, dateOnly: true);
        }
        foreach ($conversions as $c) {
            $steps[] = $this->step('customer', $c->created_at, 'Became a customer', 'Saved by the artist · can now sign in, ask for quotes and book online', $c->artist);
        }
        foreach ($quotes as $q) {
            $steps[] = $this->step('quote', $q->created_at, 'Asked for a quote', $q->design_name ?: null, $q->artist) + ['quoteId' => (int) $q->id];
        }
        foreach ($appointments as $a) {
            $steps[] = $this->step('booked', $a->created_at, 'Appointment booked', $a->design_name ?: null, $a->artist) + ['appointmentId' => (int) $a->id];
            if ($a->completed_at) {
                $steps[] = $this->step('done', $a->completed_at, 'Tattoo done', $a->design_name ?: null, $a->artist) + ['appointmentId' => (int) $a->id];
            }
        }

        // Date-only steps sort as the end of that day so same-day events read in order.
        usort($steps, static fn (array $a, array $b): int => strcmp(self::sortKey($a), self::sortKey($b)));
        if (count($steps) > self::MAX) {
            $steps = [...array_slice($steps, 0, 5), ...array_slice($steps, -(self::MAX - 5))];
        }
        if ($cameAsWalkIn && $conversions->isEmpty() && $walkIns->isNotEmpty()) {
            $steps[] = ['kind' => 'pending', 'at' => null, 'title' => 'Not saved as a customer yet', 'detail' => 'Use “Save as customer” on their walk-in once the consent form is signed.', 'artist' => null];
        }

        return $steps;
    }

    /** True when a walk-in customer has a record of this walk-in in the CustomerQuery sense. */
    public static function isWalkIn(User $customer): bool
    {
        return (string) $customer->walkin === '1' || $customer->from_type === CustomerQuery::WALK_IN_FROM_TYPE;
    }

    /** @return array<string, mixed> */
    private function step(string $kind, mixed $at, string $title, ?string $detail = null, ?string $artist = null, bool $dateOnly = false): array
    {
        return [
            'kind' => $kind,
            'at' => $dateOnly ? ShopTime::day($at) : ShopTime::stamp($at),
            'dateOnly' => $dateOnly,
            'title' => $title,
            'detail' => $detail,
            'artist' => $artist ?: null,
        ];
    }

    /** @param array<string, mixed> $step */
    private static function sortKey(array $step): string
    {
        $at = (string) ($step['at'] ?? '');

        return $step['dateOnly'] ? $at.'T23:59:59' : $at;
    }
}
