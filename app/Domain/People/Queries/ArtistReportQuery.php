<?php

declare(strict_types=1);

namespace App\Domain\People\Queries;

use App\Domain\Billing\DTOs\ExportColumn;
use App\Domain\Billing\DTOs\ExportSpec;
use App\Domain\People\DTOs\ArtistReportFilters;
use App\Domain\People\Support\Phone;
use App\Domain\People\Support\PlanPill;
use App\Http\Resources\Spa\People\Artists\ArtistRowResource;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Admin › Artist report: artists not on hold (the legacy PDF included held accounts; the list and
 * both exports now leave them out), filtered by sales rep, plan tier and sign-up date.
 */
final class ArtistReportQuery
{
    private const TZ = 'America/Los_Angeles';

    public const SORT = ['createdAt' => 'users.created_at', 'name' => 'users.name', 'email' => 'users.email', 'city' => 'users.city', 'state' => 'users.state'];

    /** @return Builder<User> */
    public function build(ArtistReportFilters $f): Builder
    {
        $query = User::query()->select('users.*')->where('users.type', 'artist')
            ->where(fn (Builder $w) => $w->whereNull('users.account_hold')->orWhere('users.account_hold', '!=', 1))
            ->with(['subscription', 'createdBy', 'artistData']);

        if ($f->q) {
            $digits = preg_replace('/\D/', '', $f->q) ?? '';
            $query->where(fn (Builder $w) => $w->where('users.name', 'like', "%{$f->q}%")
                ->orWhere('users.email', 'like', "%{$f->q}%")
                ->orWhere('users.city', 'like', "%{$f->q}%")
                ->orWhere('users.state', 'like', "%{$f->q}%")
                ->when(strlen($digits) >= 3, fn (Builder $p) => $p->orWhere('users.phone', 'like', "%{$digits}%")));
        }
        if ($f->salesRep === 'admin') {
            $query->where('users.created_by', 0);
        } elseif ($f->salesRep !== null && ctype_digit($f->salesRep)) {
            $query->where('users.created_by', (int) $f->salesRep);
        }
        if ($f->tier === 'none') {
            $query->whereDoesntHave('subscriptions', fn (Builder $s) => $s->where('is_plan_active', 1));
        } elseif ($f->tier === 'Limited Access') {
            $query->whereHas('subscriptions', fn (Builder $s) => $s->where('is_plan_active', 1)->where('tier_state', 'tier_l'));
        } elseif ($f->tier) {
            $query->whereHas('subscriptions', fn (Builder $s) => $s->where('is_plan_active', 1)->where('plan_name', $f->tier)
                ->where(fn (Builder $t) => $t->whereNull('tier_state')->orWhere('tier_state', '!=', 'tier_l')));
        }
        if ($f->from) {
            $query->where('users.created_at', '>=', Carbon::parse($f->from, self::TZ)->startOfDay());
        }
        if ($f->to) {
            $query->where('users.created_at', '<=', Carbon::parse($f->to, self::TZ)->endOfDay());
        }

        return $query;
    }

    /** @return array<string, mixed> */
    public static function row(User $a): array
    {
        $cc = $a->artistData?->cc_fees_percentage;

        return [
            'id' => $a->id,
            'name' => $a->name,
            'email' => $a->email,
            'phone' => $a->phone,
            'phoneFormatted' => Phone::format($a->phone),
            'signUpDate' => $a->created_at?->format('Y-m-d\TH:i:s'),
            'salesRep' => ArtistRowResource::salesRep($a),
            'salesRepId' => (int) $a->created_by ?: null,
            'tier' => PlanPill::tier($a->subscription),
            'city' => $a->city,
            'state' => $a->state,
            'ccCharge' => $cc !== null && $cc !== '' ? (float) $cc : null,
        ];
    }

    /** @return array{salesReps: list<array{value: string, label: string}>, tiers: list<array{value: string, label: string}>} */
    public function filterOptions(): array
    {
        $reps = User::query()->where('type', 'sales')->orderBy('name')->get(['id', 'name', 'email'])
            ->map(fn (User $u): array => ['value' => (string) $u->id, 'label' => $u->name ?: $u->email])->all();
        $plans = Subscription::query()->where('is_plan_active', 1)->whereNotNull('plan_name')->distinct()->pluck('plan_name')->all();
        $tiers = array_values(array_unique([...$plans, 'Limited Access']));
        sort($tiers);

        return [
            'salesReps' => [['value' => 'admin', 'label' => 'Admin'], ...$reps],
            'tiers' => [...array_map(fn (string $t): array => ['value' => $t, 'label' => $t], $tiers), ['value' => 'none', 'label' => 'No plan']],
        ];
    }

    public function export(ArtistReportFilters $f): ExportSpec
    {
        $rows = $this->build($f)->orderByDesc('users.created_at')->limit(10000)->get()->map(fn (User $a): array => self::row($a));

        return new ExportSpec(
            'artist-report',
            'TattooMe Artist Report',
            $f->from || $f->to ? 'Signed up '.($f->from ?? '…').' – '.($f->to ?? '…') : 'All sign-up dates',
            [
                new ExportColumn('id', 'Artist ID', fn (array $r): int => (int) $r['id'], width: 10),
                new ExportColumn('zipName', 'Artist Zip Name', fn (array $r): string => $r['id'].'_'.preg_replace('/\s+/', '_', (string) $r['name']), width: 26),
                new ExportColumn('name', 'Artist Name', fn (array $r): string => (string) $r['name'], width: 24),
                new ExportColumn('email', 'Email', fn (array $r): string => (string) $r['email'], width: 32),
                new ExportColumn('phone', 'Phone', fn (array $r): string => (string) $r['phoneFormatted'], width: 16),
                new ExportColumn('signUp', 'Sign Up Date', fn (array $r): string => $r['signUpDate'] ? Carbon::parse($r['signUpDate'])->format('m/d/Y') : '', width: 14),
                new ExportColumn('salesRep', 'Sales Rep', fn (array $r): string => (string) $r['salesRep'], width: 20),
                new ExportColumn('plan', 'Plan', fn (array $r): string => (string) $r['tier'], width: 16),
                new ExportColumn('city', 'City', fn (array $r): string => (string) ($r['city'] ?? ''), width: 16),
                new ExportColumn('state', 'State', fn (array $r): string => (string) ($r['state'] ?? ''), width: 10),
                new ExportColumn('ccCharge', 'CC Charge %', fn (array $r): string => $r['ccCharge'] !== null ? number_format($r['ccCharge'], 2) : '', width: 12),
            ],
            $rows,
        );
    }
}
