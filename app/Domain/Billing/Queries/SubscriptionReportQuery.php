<?php

declare(strict_types=1);

namespace App\Domain\Billing\Queries;

use App\Domain\Billing\DTOs\ExportColumn;
use App\Domain\Billing\DTOs\ExportSpec;
use App\Domain\Billing\DTOs\ReportFilters;
use App\Domain\Billing\Support\BillingRules;
use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/** Every subscription period with filters, totals and the tier exports (bank numbers masked). */
final class SubscriptionReportQuery
{
    public const SORT = ['id' => 'id', 'createdAt' => 'created_at', 'expiresAt' => 'expires_at'];

    public function __construct(private readonly SubscriptionPresenter $present) {}

    public function build(ReportFilters $f): Builder
    {
        return Subscription::query()
            ->with('user:id,name,email,username,profile_image')
            ->when($f->planId, fn (Builder $q, int $id) => $q->where('subscription_id', $id))
            ->when($f->status, fn (Builder $q, string $s) => $q->where('status', $s))
            ->when($f->paymentOption === 'none', fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereNull('payment_option')->orWhere('payment_option', '')))
            ->when(in_array($f->paymentOption, ['ach', 'zelle'], true), fn (Builder $q) => $q->where('payment_option', $f->paymentOption))
            ->when($f->from, fn (Builder $q, string $d) => $q->where('created_at', '>=', Carbon::parse($d, BillingRules::TZ)->startOfDay()))
            ->when($f->to, fn (Builder $q, string $d) => $q->where('created_at', '<=', Carbon::parse($d, BillingRules::TZ)->endOfDay()))
            ->when($f->search, fn (Builder $q, string $s) => $q->whereHas('user', fn (Builder $u) => $u->where(fn (Builder $w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%"))));
    }

    /** @return array{listPrice: float, amountPaid: float, rows: int} */
    public function totals(ReportFilters $f): array
    {
        $t = $this->build($f)->toBase()->selectRaw('COALESCE(SUM(CAST(subscription_plan AS DECIMAL(12,2))),0) as price, COALESCE(SUM(amount_paid),0) as paid, COUNT(*) as n')->first();

        return ['listPrice' => round((float) ($t->price ?? 0), 2), 'amountPaid' => round((float) ($t->paid ?? 0), 2), 'rows' => (int) ($t->n ?? 0)];
    }

    /** @return list<array{value: string, count: int}> */
    public function statuses(): array
    {
        return Subscription::query()->whereNotNull('status')->where('status', '!=', '')
            ->selectRaw('status, count(*) as c')->groupBy('status')->orderBy('status')->get()
            ->map(fn ($r): array => ['value' => (string) $r->status, 'count' => (int) $r->c])->all();
    }

    /** @return array<int, float> */
    public function planPrices(): array
    {
        return SubscriptionPlan::query()->pluck('price', 'id')->map(fn ($p): float => (float) $p)->all();
    }

    public function export(ReportFilters $f, ?int $tier): ExportSpec
    {
        $filters = $tier ? new ReportFilters($f->search, $tier, $f->status, $f->paymentOption, $f->from, $f->to) : $f;
        $prices = $this->planPrices();
        $rows = $this->build($filters)->orderByDesc('id')->limit(20000)->get();
        $stamp = fn ($d): string => $d ? Carbon::parse($d)->format('Y-m-d H:i:s') : '';

        return new ExportSpec(
            $tier ? "tier-{$tier}-subscriptions" : 'subscriptions',
            $tier ? "Tier {$tier} subscriptions" : 'Subscriptions',
            $f->subtitle(),
            [
                new ExportColumn('id', '#', fn (Subscription $s) => $s->id, width: 8),
                new ExportColumn('artist', 'Artist Name', fn (Subscription $s) => $s->user?->name ?? '', width: 24),
                new ExportColumn('email', 'Artist Email', fn (Subscription $s) => $s->user?->email ?? '', width: 30),
                new ExportColumn('gettingPlan', 'Getting Plan', fn (Subscription $s) => (float) $s->subscription_plan, money: true, total: true),
                new ExportColumn('updatedPlan', 'Updated Plan', function (Subscription $s) use ($prices) {
                    $id = $this->present->planIdOf($s);

                    return $id !== null ? ($prices[$id] ?? null) : null;
                }, money: true),
                new ExportColumn('amountPaid', 'Amount Paid', fn (Subscription $s) => (float) ($s->amount_paid ?? 0), money: true, total: true, width: 13),
                new ExportColumn('bank', 'ACH Bank', fn (Subscription $s) => (string) $s->ach_bank_name, width: 26),
                new ExportColumn('account', 'ACH Account', fn (Subscription $s) => (string) $this->present->mask($s->ach_account_number)),
                new ExportColumn('routing', 'ACH Routing', fn (Subscription $s) => (string) $this->present->mask($s->ach_routing_number)),
                new ExportColumn('status', 'Status', fn (Subscription $s) => ucfirst((string) $s->status), width: 16),
                new ExportColumn('created', 'Created At', fn (Subscription $s) => $stamp($s->created_at), width: 20),
                new ExportColumn('updated', 'Updated At', fn (Subscription $s) => $stamp($s->updated_at), width: 20),
            ],
            $rows,
        );
    }
}
