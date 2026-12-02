<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\Customer\Support\ShopTime;
use App\Domain\People\Support\Phone;
use App\Models\LeadSource;
use App\Models\Spa\Auth\UserSession;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Admin › Customer detail: profile, KPIs, linked artists, recent appointments and the journey.
 * `$artistIds` narrows the counts to the viewer's artists (null = every artist).
 */
final class CustomerSummary
{
    public function __construct(private readonly CustomerJourney $journey) {}

    /**
     * @param  Collection<int, int>|null  $artistIds
     * @return array<string, mixed>
     */
    public function for(User $c, ?Collection $artistIds = null): array
    {
        $scope = fn ($q, string $column = 'artist_id') => $artistIds === null ? $q : $q->whereIn($column, $artistIds->all() ?: [0]);
        $creator = $c->created_by ? User::query()->select('id', 'name', 'type')->find($c->created_by) : null;
        $payments = $scope(DB::table('payments')->where('customer_id', $c->id))
            ->selectRaw('COUNT(*) AS c, COALESCE(SUM(deposit_total), 0) AS paid')->first();
        $conversions = $scope(DB::table('customer_conversions')->where('user_id', $c->id))->get(['artist_id', 'created_at']);
        $recent = $scope(DB::table('appointments as x')->leftJoin('users as a', 'a.id', '=', 'x.artist_id')->where('x.user_id', $c->id), 'x.artist_id')
            ->orderByDesc('x.id')->limit(8)
            ->get(['x.id', 'x.appointment_identifier', 'x.appointment_status', 'x.design_name', 'x.start_datetime', 'x.availability', 'x.created_at', 'a.name as artist']);
        $artists = User::query()->whereIn('id', $conversions->pluck('artist_id')->all() ?: [0])->get(['id', 'name', 'profile_image'])->keyBy('id');

        return [
            'id' => (int) $c->id,
            'name' => (string) $c->name,
            'username' => (string) $c->username,
            'email' => (string) $c->email,
            'phone' => $c->phone ?: null,
            'phoneFormatted' => Phone::format($c->phone),
            'address' => $c->address ?: null,
            'city' => $c->city ?: null,
            'state' => $c->state ?: null,
            'zipcode' => $c->zipcode ?: null,
            'dob' => ShopTime::day($c->dob),
            'sex' => $c->sex ? strtoupper((string) $c->sex) : null,
            'leadSource' => $this->leadSource($c),
            'avatarUrl' => SpaSession::avatarUrl($c),
            'isWalkIn' => CustomerJourney::isWalkIn($c),
            'emailVerified' => $c->email_verified_at !== null,
            'note' => $c->note ?: null,
            'createdAt' => ShopTime::stamp($c->created_at),
            'lastLoginAt' => $this->lastLogin($c),
            'createdBy' => $creator ? ['id' => (int) $creator->id, 'name' => (string) $creator->name, 'role' => strtoupper((string) $creator->type)] : null,
            'stats' => [
                'quotes' => $scope(DB::table('quotes')->where('user_id', $c->id))->count(),
                'appointments' => $scope(DB::table('appointments')->where('user_id', $c->id))->count(),
                'payments' => (int) ($payments->c ?? 0),
                'totalPaid' => round((float) ($payments->paid ?? 0), 2),
            ],
            'journey' => $this->journey->for($c, $artistIds),
            'artists' => $conversions->map(fn ($x): array => [
                'id' => (int) $x->artist_id,
                'name' => $artists[$x->artist_id]->name ?? 'Artist',
                'avatarUrl' => isset($artists[$x->artist_id]) ? SpaSession::avatarUrl($artists[$x->artist_id]) : null,
                'since' => ShopTime::stamp($x->created_at),
            ])->values()->all(),
            'recentAppointments' => $recent->map(fn ($a): array => [
                'id' => (int) $a->id,
                'identifier' => (string) $a->appointment_identifier,
                'status' => $a->appointment_status ?: null,
                'designName' => $a->design_name ?: null,
                'startAt' => ShopTime::stamp($a->start_datetime),
                'date' => preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $a->availability) ? substr((string) $a->availability, 0, 10) : null,
                'artist' => $a->artist,
                'createdAt' => ShopTime::stamp($a->created_at),
            ])->values()->all(),
        ];
    }

    private function leadSource(User $c): ?string
    {
        if (! $c->lead_source) {
            return $c->other_lead_source ?: null;
        }
        $name = is_numeric($c->lead_source)
            ? trim((string) LeadSource::query()->whereKey($c->lead_source)->value('lead_source_name'))
            : (string) $c->lead_source;

        return ($name === '' || $name === 'Other') && $c->other_lead_source ? (string) $c->other_lead_source : ($name ?: null);
    }

    private function lastLogin(User $c): ?string
    {
        $at = UserSession::query()->where('user_id', $c->id)->where('guard', 'customers')->where('login_as', 0)->max('created_at');

        return $at ? ShopTime::stamp($at) : null;
    }
}
