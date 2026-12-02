<?php

declare(strict_types=1);

namespace App\Domain\Billing\Support;

/** Fixed facts of the billing catalog shared by services, queries and presenters. */
final class BillingRules
{
    /** The free plan (trials and Limited Access). */
    public const LIMITED_PLAN_ID = 4;

    public const TZ = 'America/Los_Angeles';

    /** Statuses that make a plan usable while it is active and not expired. */
    public const USABLE_STATUSES = ['Paid', 'Active', 'Processing Payment', 'Renew', 'Limited'];

    public const PAID_STATUSES = ['Paid', 'Active', 'Processing Payment', 'Renew'];

    public const VERIFICATION_STATUSES = ['Pending Verification', 'Verification Started', 'Action Required'];

    /** Plan ids by name, for legacy rows written without subscriptions.subscription_id. */
    public const PLAN_ID_BY_NAME = ['starter' => 1, 'premium' => 2, 'elite' => 3, 'limited' => 4, 'limited access' => 4];
}
