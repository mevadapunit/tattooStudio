<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Services\StripeService;
use Stripe\Stripe;

/** Stripe settings for the billing screens (keys only from config/services.php → .env). */
final class StripeGateway
{
    public function configured(): bool
    {
        return (string) config('services.stripe.secret') !== '' && (string) config('services.stripe.key') !== '';
    }

    public function publishableKey(): ?string
    {
        return config('services.stripe.key') ?: null;
    }

    /** "test" or "live", from the key prefix (never charge live keys from a dev box). */
    public function mode(): string
    {
        return str_starts_with((string) config('services.stripe.key'), 'pk_live_') ? 'live' : 'test';
    }

    /** The legacy Stripe client (customers, Financial Connections, ACH intents). */
    public function client(): StripeService
    {
        Stripe::setApiKey((string) config('services.stripe.secret'));

        return new StripeService(request());
    }
}
