<?php

declare(strict_types=1);

namespace App\Domain\People\Queries;

use App\Domain\People\Enums\ActivityAction;
use App\Domain\People\Services\ActivityLog;
use App\Domain\People\Support\PlanPill;
use App\Domain\People\Support\StoredFile;
use App\Models\ArtistAgreement;
use App\Models\Spa\Auth\PasswordInvite;
use App\Models\Spa\Auth\UserSession;
use App\Models\Style;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Everything the artist detail page shows beyond the profile columns: subscription history,
 * the signed agreement, activity counts, staff activity, last sign-in and invite state.
 */
final class ArtistDetailQuery
{
    public function __construct(private readonly ActivityLog $activity) {}

    /** @return array<string, mixed> */
    public function extras(User $artist): array
    {
        $id = (int) $artist->id;
        $data = $artist->artistData;
        $styleIds = array_values(array_filter([$data?->specialty, $data?->specialty2, $data?->specialty3, $data?->specialty4, $data?->specialty5]));
        $styles = $styleIds ? Style::query()->whereIn('id', $styleIds)->pluck('title', 'id') : collect();
        $subscriptions = Subscription::query()->where('user_id', $id)->orderByDesc('id')->limit(12)->get();
        $current = $subscriptions->first(fn (Subscription $s): bool => (int) $s->is_plan_active === 1);
        $agreement = ArtistAgreement::query()->where('artist_id', $id)->latest('id')->first();

        return [
            'specialtyNames' => collect($styleIds)->map(fn ($sid) => $styles[$sid] ?? null)->filter()->values()->all(),
            'plan' => PlanPill::of($current),
            'planExpiresAt' => $current?->expires_at ? substr((string) $current->expires_at, 0, 10) : null,
            'subscriptions' => $subscriptions->map(fn (Subscription $s): array => [
                'id' => $s->id,
                'planName' => (string) $s->plan_name,
                'amountPaid' => (float) $s->amount_paid,
                'status' => $s->status,
                'tierState' => $s->tier_state,
                'isPlanActive' => (int) $s->is_plan_active === 1,
                'subscriptionDate' => $s->subscription_date ? substr((string) $s->subscription_date, 0, 10) : null,
                'expiresAt' => $s->expires_at ? substr((string) $s->expires_at, 0, 10) : null,
                'createdAt' => $s->created_at?->format('Y-m-d\TH:i:s'),
                'badge' => PlanPill::named($s),
            ])->all(),
            'agreement' => $agreement ? [
                'id' => $agreement->id,
                'artistName' => $agreement->artist_name,
                'artistEmail' => $agreement->artist_email,
                'signedAt' => $agreement->signed_at?->format('Y-m-d\TH:i:s'),
                'pdf' => StoredFile::ref('', $agreement->agreement_pdf),
                'signature' => StoredFile::ref('', $agreement->signature_image),
            ] : null,
            'stats' => [
                'quotes' => DB::table('quotes')->where('artist_id', $id)->count(),
                'appointments' => DB::table('appointments')->where('artist_id', $id)->count(),
                'customers' => DB::table('customer_conversions')->where('artist_id', $id)->count(),
                'artworks' => DB::table('artworks')->where('user_id', $id)->count(),
                'referrals' => DB::table('referrals')->where('artist_id', $id)->count(),
            ],
            'activity' => $this->activityFor($artist, $agreement),
            'lastLoginAt' => $this->lastLogin($id),
            'invitePending' => PasswordInvite::query()->where('email', $artist->email)->whereNull('used_at')->where('expires_at', '>', now())->exists(),
        ];
    }

    public function lastLogin(int $userId): ?string
    {
        $at = UserSession::query()->where('user_id', $userId)->where('login_as', false)->where('studio_admin', false)->max('created_at');

        return $at ? str_replace(' ', 'T', substr((string) $at, 0, 19)) : null;
    }

    /** @return list<array<string, mixed>> */
    private function activityFor(User $artist, ?ArtistAgreement $agreement): array
    {
        $rows = $this->activity->for(ActivityLog::ARTIST, (int) $artist->id)->map(fn ($l): array => [
            'id' => $l->id,
            'action' => $l->action,
            'label' => ActivityAction::labelFor($l->action),
            'actor' => $l->actor_name ?: ($l->actor_id ? 'Someone' : 'System'),
            'meta' => $l->meta,
            'at' => $l->created_at?->format('Y-m-d\TH:i:s'),
        ])->all();

        $has = fn (string $action): bool => collect($rows)->contains('action', $action);
        if (! $has(ActivityAction::ArtistCreate->value)) {
            $creator = (int) $artist->created_by !== 0 ? $artist->createdBy?->name : null;
            $rows[] = ['id' => 0, 'action' => ActivityAction::ArtistCreate->value, 'label' => 'Account created', 'actor' => $creator ?: 'Admin', 'meta' => null, 'at' => $artist->created_at?->format('Y-m-d\TH:i:s')];
        }
        if ($agreement?->signed_at && ! $has(ActivityAction::ArtistAgreementSigned->value)) {
            $rows[] = ['id' => -1, 'action' => ActivityAction::ArtistAgreementSigned->value, 'label' => 'Agreement signed', 'actor' => $artist->name, 'meta' => null, 'at' => $agreement->signed_at->format('Y-m-d\TH:i:s')];
        }
        usort($rows, fn (array $a, array $b): int => strcmp((string) $b['at'], (string) $a['at']));

        return $rows;
    }
}
