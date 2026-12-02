<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Exceptions\BillingFailure;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Stripe Financial Connections: the bank-login session and the account it linked. */
final class FinancialConnections
{
    public function __construct(private readonly StripeGateway $stripe) {}

    /** @return array{sessionId: string, clientSecret: string, publishableKey: ?string} */
    public function start(User $user): array
    {
        $this->assertConfigured();
        try {
            $client = $this->stripe->client();
            if (! $user->stripe_customer_id) {
                $user->stripe_customer_id = $client->createCustomer($user->name, $user->email)->id;
                $user->save();
            }
            $session = $client->createFinancialConnectionsSession($user->stripe_customer_id, request());

            return ['sessionId' => (string) $session->id, 'clientSecret' => (string) $session->client_secret, 'publishableKey' => $this->stripe->publishableKey()];
        } catch (Throwable $e) {
            Log::error('FinancialConnections createSession error: '.$e->getMessage());
            throw BillingFailure::of(502, 'STRIPE_ERROR', "Couldn't start bank linking. Please try again.");
        }
    }

    /** @return array{linked: bool, account: array<string, mixed>|null} */
    public function status(string $sessionId): array
    {
        $this->assertConfigured();
        try {
            $client = $this->stripe->client();
            $session = $client->retrieveFinancialConnectionsSession($sessionId);
            if (empty($session->accounts->data)) {
                return ['linked' => false, 'account' => null];
            }
            $fc = $client->retrieveFcAccount($session->accounts->data[0]->id);
            $types = (array) ($fc->supported_payment_method_types ?? []);

            return ['linked' => true, 'account' => [
                'id' => (string) $fc->id,
                'bankName' => $fc->institution_name ?? null,
                'last4' => $fc->last4 ?? null,
                'accountType' => ($fc->subcategory ?? null) === 'savings' ? 'SAVINGS' : 'CHECKING',
                'status' => $fc->status ?? null,
                'usable' => $types === [] || in_array('us_bank_account', $types, true),
            ]];
        } catch (Throwable $e) {
            Log::error('FinancialConnections status error: '.$e->getMessage());
            throw BillingFailure::of(502, 'STRIPE_ERROR', "Couldn't check the linked bank. Please try again.");
        }
    }

    private function assertConfigured(): void
    {
        if (! $this->stripe->configured()) {
            throw BillingFailure::of(503, 'STRIPE_UNAVAILABLE', 'Bank payments are temporarily unavailable. Please try again later.');
        }
    }
}
