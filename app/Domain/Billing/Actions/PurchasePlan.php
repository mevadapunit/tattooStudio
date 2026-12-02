<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Exceptions\BillingFailure;
use App\Domain\Billing\Services\AchBilling;
use App\Domain\Billing\Services\ArtistBillingOverview;
use App\Domain\Billing\Services\StripeGateway;
use App\Models\AchDetail;
use App\Models\SubscriptionPlan;
use App\Models\User;

/**
 * Artist subscribes or changes plan with the primary bank: with an active paid plan it's a plan
 * change (new plan starts today, no proration), otherwise a new subscription. Price and name come
 * from the subscription_plan row, never from the request.
 *
 * @return array<string, mixed> ACH flow result (message, state, …)
 */
final class PurchasePlan
{
    public function __construct(
        private readonly AchBilling $ach,
        private readonly ArtistBillingOverview $overview,
        private readonly StripeGateway $stripe,
    ) {}

    /** @return array<string, mixed> */
    public function handle(User $artist, int $planId): array
    {
        if (! $this->stripe->configured()) {
            throw BillingFailure::of(503, 'STRIPE_UNAVAILABLE', 'Bank payments are temporarily unavailable. Please try again later.');
        }
        $plan = SubscriptionPlan::find($planId) ?? throw BillingFailure::invalid('Choose a plan', ['planId' => 'Choose a plan']);
        if ((float) $plan->price <= 0) {
            throw BillingFailure::conflict('The free plan can’t be purchased. Use “Continue with Limited Access” instead.');
        }
        $bank = AchDetail::query()->where('user_id', $artist->id)->where('is_primary', true)->first()
            ?? throw BillingFailure::invalid('Link a bank account first.');

        $current = $this->overview->activePaid((int) $artist->id);
        if ($current && (int) $current->subscription_id === (int) $plan->id) {
            throw BillingFailure::conflict("You're already on the {$plan->name} plan.");
        }

        $result = $current ? $this->ach->changePlan($artist, $current, $plan, $bank) : $this->ach->subscribe($artist, $plan, $bank);
        if (! ($result['success'] ?? false)) {
            throw BillingFailure::of((int) ($result['status'] ?? 422), 'BILLING_FAILED', (string) ($result['message'] ?? 'The payment could not be started.'));
        }
        unset($result['success'], $result['status'], $result['achDetail']);

        return $result;
    }
}
