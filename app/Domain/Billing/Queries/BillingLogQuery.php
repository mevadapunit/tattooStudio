<?php

declare(strict_types=1);

namespace App\Domain\Billing\Queries;

use App\Domain\Billing\DTOs\ExportColumn;
use App\Domain\Billing\DTOs\ExportSpec;
use App\Domain\Billing\Support\BillingRules;
use App\Models\SubscriptionFailureLog;
use App\Models\SubscriptionSuccessLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/** Admin › Billing logs: successful payments (+ export) and ACH failures. */
final class BillingLogQuery
{
    public const SUCCESS_SORT = ['paidAt' => 'paid_at', 'amountPaid' => 'amount_paid', 'planName' => 'plan_name'];

    public const FAILURE_SORT = ['createdAt' => 'created_at', 'attemptNumber' => 'attempt_number', 'paymentPrice' => 'payment_price'];

    public const FAILURE_STATUSES = ['Pending', 'Retried', 'Resolved', 'Stopped'];

    public function success(?string $search, ?string $from, ?string $to, ?int $artistId, ?string $plan): Builder
    {
        return SubscriptionSuccessLog::query()
            ->with('user:id,name,email,username,profile_image')
            ->when($from, fn (Builder $q, string $d) => $q->where('paid_at', '>=', Carbon::parse($d, BillingRules::TZ)->startOfDay()))
            ->when($to, fn (Builder $q, string $d) => $q->where('paid_at', '<=', Carbon::parse($d, BillingRules::TZ)->endOfDay()))
            ->when($artistId, fn (Builder $q, int $id) => $q->where('user_id', $id))
            ->when($plan, fn (Builder $q, string $p) => $q->where('plan_name', $p))
            ->when($search, fn (Builder $q, string $s) => $this->searchUser($q, $s));
    }

    public function failures(?string $search, ?int $artistId, ?string $plan): Builder
    {
        return SubscriptionFailureLog::query()
            ->with('user:id,name,email,username,profile_image')
            ->when($artistId, fn (Builder $q, int $id) => $q->where('user_id', $id))
            ->when($plan, fn (Builder $q, string $p) => $q->where('plan_name', $p))
            ->when($search, fn (Builder $q, string $s) => $this->searchUser($q, $s));
    }

    /** @return array<string, int> Counts per status plus `all`, for the status tabs. */
    public function failureCounts(Builder $base): array
    {
        $rows = (clone $base)->toBase()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $counts = ['all' => (int) $rows->sum()];
        foreach (self::FAILURE_STATUSES as $s) {
            $counts[$s] = (int) ($rows[$s] ?? 0);
        }

        return $counts;
    }

    /** Plan names present in each log, for the Plan filters. @return array{successPlans: list<array{value:string,count:int}>, failurePlans: list<array{value:string,count:int}>} */
    public function options(): array
    {
        $group = fn (Builder $q): array => $q->toBase()->whereNotNull('plan_name')->selectRaw('plan_name, count(*) as c')->groupBy('plan_name')->orderBy('plan_name')->get()
            ->map(fn ($r): array => ['value' => (string) $r->plan_name, 'count' => (int) $r->c])->all();

        return ['successPlans' => $group(SubscriptionSuccessLog::query()), 'failurePlans' => $group(SubscriptionFailureLog::query())];
    }

    public function successExport(Builder $query, ?string $from, ?string $to): ExportSpec
    {
        $us = fn (?string $d): ?string => $d ? Carbon::parse($d)->format('m/d/Y') : null;
        [$f, $t] = [$us($from), $us($to)];
        $range = $f && $t ? "{$f} - {$t}" : ($f ? "From {$f}" : ($t ? "Upto {$t}" : 'All Records'));
        $paid = fn (SubscriptionSuccessLog $r): ?Carbon => $r->paid_at ? Carbon::parse($r->paid_at, BillingRules::TZ) : null;

        return new ExportSpec('subscription-payments', 'Subscription Report', "Report Date Range: {$range}", [
            new ExportColumn('id', 'ID', fn (SubscriptionSuccessLog $r) => $r->id, width: 8),
            new ExportColumn('artist', 'Artist Name', fn (SubscriptionSuccessLog $r) => $r->user?->name ?? '', width: 22),
            new ExportColumn('email', 'Artist Email', fn (SubscriptionSuccessLog $r) => $r->user?->email ?? '', width: 30),
            new ExportColumn('plan', 'Plan Name', fn (SubscriptionSuccessLog $r) => (string) $r->plan_name),
            new ExportColumn('amount', 'Amount Paid ($)', fn (SubscriptionSuccessLog $r) => round((float) $r->amount_paid, 2), money: true, total: true),
            new ExportColumn('customer', 'Stripe Customer ID', fn (SubscriptionSuccessLog $r) => (string) $r->stripe_customer_id, width: 24),
            new ExportColumn('intent', 'Stripe Payment Intent ID', fn (SubscriptionSuccessLog $r) => (string) $r->stripe_payment_intent_id, width: 32),
            new ExportColumn('date', 'Payment Date', fn (SubscriptionSuccessLog $r) => $paid($r)?->format('m/d/Y') ?? ''),
            new ExportColumn('time', 'Payment Time', fn (SubscriptionSuccessLog $r) => $paid($r)?->format('h:i A') ?? '', width: 12),
            new ExportColumn('subscription', 'Subscription ID', fn (SubscriptionSuccessLog $r) => $r->subscription_id ?? ''),
        ], $query->orderByDesc('paid_at')->limit(20000)->get());
    }

    private function searchUser(Builder $q, string $s): Builder
    {
        return $q->whereHas('user', fn (Builder $u) => $u->where(fn (Builder $w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%")));
    }
}
