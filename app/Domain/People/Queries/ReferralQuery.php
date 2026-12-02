<?php

declare(strict_types=1);

namespace App\Domain\People\Queries;

use App\Domain\Customer\Support\ShopTime;
use App\Domain\People\DTOs\ReferralFilters;
use App\Domain\People\Enums\ReferralStatus;
use App\Models\Referral;
use Illuminate\Database\Eloquent\Builder;

/**
 * Referral lists, filters and KPIs. A Pending referral past `expires_at` counts as Expired
 * everywhere (the nightly job that flips the stored status may not have run yet). `expires_at`
 * is stored as shop wall-clock time and isn't cast by the model, so it is compared in SQL.
 */
final class ReferralQuery
{
    public const SORT = [
        'createdAt' => 'referrals.created_at',
        'name' => 'referrals.referred_firstname',
        'email' => 'referrals.referred_email',
        'status' => 'referrals.status',
        'credit' => 'referrals.credit',
    ];

    /** SQL for the effective status (stored status, with lapsed Pending rows as Expired). */
    public function statusSql(): string
    {
        $now = ShopTime::now()->format('Y-m-d H:i:s');

        return "(CASE WHEN referrals.status = 'Pending' AND referrals.expires_at IS NOT NULL AND referrals.expires_at < '{$now}' THEN 'Expired' ELSE referrals.status END)";
    }

    public function filtered(Builder $query, ReferralFilters $f): Builder
    {
        if ($f->q !== null) {
            $digits = preg_replace('/\D/', '', $f->q) ?? '';
            $like = '%'.addcslashes($f->q, '%_\\').'%';
            $handle = '%'.addcslashes(ltrim($f->q, '@'), '%_\\').'%';
            $query->where(function (Builder $w) use ($like, $handle, $digits): void {
                $w->where('referrals.referred_firstname', 'like', $like)
                    ->orWhere('referrals.referred_lastname', 'like', $like)
                    ->orWhereRaw("CONCAT(referrals.referred_firstname, ' ', COALESCE(referrals.referred_lastname, '')) LIKE ?", [$like])
                    ->orWhere('referrals.referred_email', 'like', $like)
                    ->orWhere('referrals.referred_instagram_id', 'like', $handle);
                if (strlen($digits) >= 3) {
                    $w->orWhereRaw("REGEXP_REPLACE(COALESCE(referrals.referred_phone, ''), '[^0-9]', '') LIKE ?", ['%'.$digits.'%']);
                }
            });
        }
        if ($f->status !== null) {
            $query->whereRaw($this->statusSql().' = ?', [$f->status->value]);
        }
        if ($f->from !== null) {
            $query->where('referrals.created_at', '>=', $f->from.' 00:00:00');
        }
        if ($f->to !== null) {
            $query->where('referrals.created_at', '<=', $f->to.' 23:59:59');
        }
        if ($f->artistId !== null) {
            $query->where('referrals.artist_id', $f->artistId);
        }

        return $query;
    }

    public function forArtist(int $artistId): Builder
    {
        return Referral::query()->where('referrals.artist_id', $artistId);
    }

    /** Referrals addressed to this email by other artists. */
    public function incoming(string $email, int $artistId): Builder
    {
        return Referral::query()->whereRaw('LOWER(referrals.referred_email) = ?', [strtolower(trim($email))])->where('referrals.artist_id', '<>', $artistId);
    }

    /** @return array<string, int|float> keyed by API status + all + creditIssued */
    public function counts(Builder $scope): array
    {
        $rows = (clone $scope)->toBase()->selectRaw($this->statusSql().' AS s, COUNT(*) AS c, COALESCE(SUM(referrals.credit), 0) AS credit')->groupByRaw('s')->get();
        $out = ['all' => 0, 'creditIssued' => 0.0];
        foreach (ReferralStatus::cases() as $status) {
            $out[$status->api()] = 0;
        }
        foreach ($rows as $row) {
            $status = ReferralStatus::tryFrom((string) $row->s);
            if ($status === null) {
                continue;
            }
            $out[$status->api()] += (int) $row->c;
            $out['all'] += (int) $row->c;
            if ($status->earnedCredit()) {
                $out['creditIssued'] += (float) $row->credit;
            }
        }

        return $out;
    }

    /** @return array{referred: int, creditEarned: float, creditAvailable: float, accepted: int, pending: int, total: int, incomingPending: int} */
    public function artistStats(int $artistId, string $email): array
    {
        $c = $this->counts($this->forArtist($artistId));
        $available = (float) $this->forArtist($artistId)->where('status', ReferralStatus::Credit->value)->sum('credit');
        $incoming = $this->incoming($email, $artistId)->whereRaw($this->statusSql().' IN (?, ?)', [ReferralStatus::Pending->value, ReferralStatus::Confirmed->value])->count();

        return [
            'referred' => $c['CONFIRMED'] + $c['ACCEPT'] + $c['CREDIT'] + $c['DEBIT'],
            'creditEarned' => (float) $c['creditIssued'],
            'creditAvailable' => $available,
            'accepted' => $c['ACCEPT'] + $c['CREDIT'] + $c['DEBIT'],
            'pending' => $c['PENDING'],
            'total' => $c['all'],
            'incomingPending' => $incoming,
        ];
    }
}
