<?php

declare(strict_types=1);

namespace App\Domain\Billing\Support;

use App\Models\AchDetail;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Spa\SpaSession;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Throwable;

/**
 * JSON shapes shared by the billing screens: plan rows, plan badge, status pill, subscription
 * rows, bank accounts and the artist chip. Bank numbers are always masked.
 */
final class SubscriptionPresenter
{
    /** @return array{id:int,name:string,price:float,description:?string} */
    public function plan(SubscriptionPlan $plan): array
    {
        return [
            'id' => (int) $plan->id,
            'name' => (string) $plan->name,
            'price' => (float) $plan->price,
            'description' => $plan->description,
        ];
    }

    public function planIdOf(Subscription $s): ?int
    {
        if ($s->subscription_id) {
            return (int) $s->subscription_id;
        }

        return BillingRules::PLAN_ID_BY_NAME[strtolower((string) $s->plan_name)] ?? null;
    }

    public function isTrial(Subscription $s): bool
    {
        return $s->tier_state === 'tier_t' || ($this->planIdOf($s) === BillingRules::LIMITED_PLAN_ID && $s->tier_state !== 'tier_l');
    }

    public function isExpired(Subscription $s): bool
    {
        return $s->expires_at !== null && $this->date($s->expires_at)?->startOfDay()->lte($this->today());
    }

    public function isUsable(Subscription $s): bool
    {
        if ((int) $s->is_plan_active !== 1 || ! $s->expires_at || $this->isExpired($s)) {
            return false;
        }

        return in_array($s->status, BillingRules::USABLE_STATUSES, true) || $this->planIdOf($s) === BillingRules::LIMITED_PLAN_ID;
    }

    /** @return array{label:string,tone:string} */
    public function badge(?Subscription $s): array
    {
        if (! $s) {
            return ['label' => 'No plan', 'tone' => 'neutral'];
        }
        if ($s->tier_state === 'tier_l') {
            return ['label' => 'Limited Access', 'tone' => 'warning'];
        }
        if ($this->isTrial($s)) {
            return ['label' => 'Trial', 'tone' => 'info'];
        }
        $tone = ['Starter' => 'info', 'Premium' => 'success', 'Elite' => 'accent'][$s->plan_name] ?? 'neutral';

        return ['label' => (string) ($s->plan_name ?: 'No plan'), 'tone' => $tone];
    }

    /** @return array{key:string,label:string,tone:string} */
    public function pill(Subscription $s): array
    {
        $status = (string) $s->status;
        $expired = $this->isExpired($s);

        return match (true) {
            $status === 'Failed' => ['key' => 'past_due', 'label' => 'Past due', 'tone' => 'danger'],
            $status === 'Processing Payment' => ['key' => 'processing', 'label' => 'Processing', 'tone' => 'info'],
            in_array($status, BillingRules::VERIFICATION_STATUSES, true) => ['key' => 'verification', 'label' => 'Verification required', 'tone' => 'warning'],
            $status === 'Verification Failed' => ['key' => 'verification_failed', 'label' => 'Verification failed', 'tone' => 'danger'],
            in_array($status, ['Cancelled', 'Cancel'], true) => ['key' => 'cancelled', 'label' => 'Cancelled', 'tone' => 'neutral'],
            (int) $s->is_plan_active !== 1 || $expired || in_array($status, ['Inactive', 'Expired'], true) => ['key' => 'inactive', 'label' => $expired ? 'Expired' : 'Inactive', 'tone' => 'neutral'],
            $s->tier_state === 'tier_l' => ['key' => 'limited', 'label' => 'Limited Access', 'tone' => 'warning'],
            $this->isTrial($s) => ['key' => 'trial', 'label' => 'Trial', 'tone' => 'info'],
            default => ['key' => 'active', 'label' => 'Active', 'tone' => 'success'],
        };
    }

    /** @return array<string, mixed> */
    public function subscription(Subscription $s): array
    {
        return [
            'id' => (int) $s->id,
            'planId' => $this->planIdOf($s),
            'planName' => (string) $s->plan_name,
            'price' => (float) $s->subscription_plan,
            'amountPaid' => (float) ($s->amount_paid ?? 0),
            'referralCredit' => $s->referral_credit_applied !== null ? (float) $s->referral_credit_applied : null,
            'status' => $s->status,
            'pill' => $this->pill($s),
            'badge' => $this->badge($s),
            'isPlanActive' => (int) $s->is_plan_active === 1,
            'usable' => $this->isUsable($s),
            'tierState' => $s->tier_state,
            'isAdminAssigned' => (bool) $s->is_admin_assigned,
            'startDate' => $this->day($s->subscription_date),
            'expiresAt' => $this->day($s->expires_at),
            'expired' => $this->isExpired($s),
            'bank' => $s->ach_bank_name || $s->ach_account_number ? ['name' => $s->ach_bank_name, 'last4' => $this->mask($s->ach_account_number)] : null,
            'futurePaymentsStopped' => (bool) $s->future_payments_stopped,
            'verificationRequired' => (bool) $s->verification_required,
            'paymentOption' => $s->payment_option,
            'createdAt' => $this->stamp($s->created_at),
        ];
    }

    /** @return array<string, mixed> */
    public function bank(AchDetail $a): array
    {
        return [
            'id' => (int) $a->id,
            'bankName' => $a->bank_name ?: 'Bank account',
            'accountType' => strtolower((string) $a->account_type) === 'savings' ? 'SAVINGS' : 'CHECKING',
            'last4' => $this->mask($a->account_number),
            'routing' => $this->mask($a->routing_number),
            'holderName' => (string) $a->account_holder_name,
            'holderType' => strtolower((string) $a->account_holder_type) === 'business' ? 'BUSINESS' : 'PERSONAL',
            'isPrimary' => (bool) $a->is_primary,
            'referenceInfo' => $a->reference_info,
            'verification' => $a->verification_method === 'financial_connections' ? 'instant' : 'micro_deposits',
            'createdAt' => $this->stamp($a->created_at),
        ];
    }

    /** @return array{id:int,name:string,email:string,username:?string,avatarUrl:?string}|null */
    public function artist(?User $u): ?array
    {
        if (! $u) {
            return null;
        }

        return [
            'id' => (int) $u->id,
            'name' => (string) $u->name,
            'email' => (string) $u->email,
            'username' => $u->username,
            'avatarUrl' => SpaSession::avatarUrl($u),
        ];
    }

    /** "••••1234" (never the full number). */
    public function mask(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value) ?? '';

        return $digits === '' ? null : '••••'.substr($digits, -4);
    }

    public function today(): CarbonInterface
    {
        return Carbon::now(BillingRules::TZ)->startOfDay();
    }

    public function day(mixed $value): ?string
    {
        return $this->date($value)?->format('Y-m-d');
    }

    /** "Mar 4, 2026" */
    public function longDay(mixed $value): string
    {
        return $this->date($value)?->format('M j, Y') ?? '—';
    }

    public function stamp(mixed $value): ?string
    {
        return $this->date($value)?->format('Y-m-d\TH:i:s');
    }

    private function date(mixed $value): ?CarbonInterface
    {
        if (! $value) {
            return null;
        }
        try {
            return $value instanceof CarbonInterface ? $value->copy() : Carbon::parse((string) $value, BillingRules::TZ);
        } catch (Throwable) {
            return null;
        }
    }
}
