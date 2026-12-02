<?php

namespace App\Services;

use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Customer;
use Stripe\PaymentMethod;
use Stripe\PaymentIntent;
use Stripe\SetupIntent;
use Stripe\FinancialConnections\Session;
use Stripe\FinancialConnections\Account;
use Stripe\Exception\ApiErrorException;

class StripeService
{
    public function __construct(Request $request = null)
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));
        $this->request = $request;
    }

    /**
     * Create a Stripe customer
     */
    public function createCustomer($name, $email)
    {
        try {
            $customer = Customer::create([
                'name' => $name,
                'email' => $email,
            ]);
            return $customer;
        } catch (ApiErrorException $e) {
            \Log::error("Stripe createCustomer error: " . $e->getMessage());
            throw new \Exception("Failed to create Stripe customer: " . $e->getMessage());
        }
    }

    /**
     * List all PaymentMethods for a customer
     */
    public function listPaymentMethods($customerId)
    {
        try {
            return PaymentMethod::all([
                'customer' => $customerId,
            ]);
        } catch (ApiErrorException $e) {
            \Log::error("Stripe listPaymentMethods error: " . $e->getMessage());
            throw new \Exception("Failed to list payment methods: " . $e->getMessage());
        }
    }

    /**
     * Create a SetupIntent for bank account verification (for ALL plans)
     * 🔥 FIXED: Let SetupIntent handle verification AND attachment
     */
    public function createSetupIntentForFreePlan($customerId, $accountNumber, $routingNumber, $accountHolderName, $accountHolderType, Request $request = null)
    {
        try {
            \Log::info("Creating PaymentMethod for customer: $customerId");

            // Step 1: Create PaymentMethod WITHOUT customer (ACH requirement)
            $paymentMethod = PaymentMethod::create([
                'type' => 'us_bank_account',
                'us_bank_account' => [
                    'account_number' => $accountNumber,
                    'routing_number' => $routingNumber,
                    'account_holder_type' => $accountHolderType,
                ],
                'billing_details' => [
                    'name' => $accountHolderName,
                ],
                // 🔥 NO customer parameter (ACH must be verified first)
            ]);

            \Log::info("PaymentMethod created: " . $paymentMethod->id);

            // Step 2: Create SetupIntent with PaymentMethod AND Customer
            // 🔥 SetupIntent will verify AND attach the PaymentMethod to Customer
            $setupIntent = SetupIntent::create([
                'customer' => $customerId, // Customer is passed HERE, not to PaymentMethod
                'payment_method' => $paymentMethod->id,
                'confirm' => true, // Verifies immediately
                'usage' => 'off_session',
                'payment_method_types' => ['us_bank_account'],
                // 'payment_method_types' => ['ach'], // NOT 'us_bank_account'
                // 'usage' => 'off_session',
                'mandate_data' => [
                    'customer_acceptance' => [
                        'type' => 'online',
                        'online' => [
                            'ip_address' => $request ? $request->ip() : request()->ip(),
                            'user_agent' => $request ? $request->userAgent() : request()->userAgent(),
                        ],
                    ],
                ],
            ]);

            \Log::info("SetupIntent created: " . $setupIntent->id . ", Status: " . $setupIntent->status);

            // 🔥 Verify the PaymentMethod is now attached to Customer
            $paymentMethod = PaymentMethod::retrieve($paymentMethod->id);
            if ($paymentMethod->customer != $customerId) {
                \Log::warning("PaymentMethod not attached to Customer after SetupIntent");
            }

            return [
                'payment_method' => $paymentMethod,
                'setup_intent' => $setupIntent,
            ];

        } catch (ApiErrorException $e) {
            \Log::error("Stripe createSetupIntentForFreePlan error: " . $e->getMessage());
            throw new \Exception("Failed to create SetupIntent: " . $e->getMessage());
        }
    }

    /**
     * Attach bank account for paid plans
     * 🔥 FIXED: Delegates to createSetupIntentForFreePlan (same logic)
     */
    public function attachBankAccount($customerId, $accountNumber, $routingNumber, $accountHolderName, $accountHolderType, Request $request = null)
    {
        return $this->createSetupIntentForFreePlan($customerId, $accountNumber, $routingNumber, $accountHolderName, $accountHolderType, $request);
    }

    /**
     * Create a Financial Connections Session for instant bank verification.
     * Customer is bound via account_holder so the linked bank can later be
     * turned into a verified PaymentMethod for that customer.
     */
    public function createFinancialConnectionsSession($customerId, Request $request = null)
    {
        try {
            $session = Session::create([
                'account_holder' => [
                    'type' => 'customer',
                    'customer' => $customerId,
                ],
                'permissions' => ['payment_method'],
                'filters' => [
                    'countries' => ['US'],
                    'account_subcategories' => ['checking'],
                ],
            ]);

            \Log::info("FinancialConnections session created: " . $session->id . " status=" . ($session->status ?? 'processing'));

            return $session;
        } catch (ApiErrorException $e) {
            \Log::error("Stripe createFinancialConnectionsSession error: " . $e->getMessage());
            throw new \Exception("Failed to create bank link session: " . $e->getMessage());
        }
    }

    /**
     * Retrieve a Financial Connections Session
     */
    public function retrieveFinancialConnectionsSession($sessionId)
    {
        try {
            return Session::retrieve($sessionId, ['expand' => ['accounts']]);
        } catch (ApiErrorException $e) {
            \Log::error("Stripe retrieveFinancialConnectionsSession error: " . $e->getMessage());
            throw new \Exception("Failed to retrieve bank link session: " . $e->getMessage());
        }
    }

    /**
     * Retrieve a Financial Connections account (linked bank account)
     * Exposes institution_name, last4, subcategory, status and supported_payment_method_types.
     */
    public function retrieveFcAccount($fcAccountId)
    {
        try {
            return Account::retrieve($fcAccountId);
        } catch (ApiErrorException $e) {
            \Log::error("Stripe retrieveFcAccount error: " . $e->getMessage());
            throw new \Exception("Failed to retrieve linked bank account: " . $e->getMessage());
        }
    }

    /**
     * Create a VERIFIED us_bank_account PaymentMethod from a Financial Connections account.
     * No micro-deposits: the resulting PaymentMethod is immediately verified.
     */
    public function createUsBankPaymentMethodFromFc($fcAccountId, $accountHolderName = null)
    {
        try {
            return PaymentMethod::create([
                'type' => 'us_bank_account',
                'us_bank_account' => [
                    'financial_connections_account' => $fcAccountId,
                ],
                'billing_details' => [
                    'name' => $accountHolderName ?: 'Bank Account Holder',
                ],
            ]);
        } catch (ApiErrorException $e) {
            \Log::error("Stripe createUsBankPaymentMethodFromFc error: " . $e->getMessage());
            throw new \Exception("Failed to create bank payment method: " . $e->getMessage());
        }
    }

    /**
     * Create a PaymentMethod from a Financial Connections account, attach it to the
     * customer via an immediately-confirmed SetupIntent and capture the mandate.
     * With FC the SetupIntent succeeds instantly (no micro-deposits).
     */
    public function attachUsBankFromFc($customerId, $fcAccountId, Request $request = null, $accountHolderName = null)
    {
        try {
            $paymentMethod = $this->createUsBankPaymentMethodFromFc($fcAccountId, $accountHolderName); // 🔥 pass name

            \Log::info("FC PaymentMethod created: " . $paymentMethod->id . " status=" . ($paymentMethod->us_bank_account->status ?? 'unknown'));

            $setupIntent = SetupIntent::create([
                'customer' => $customerId,
                'payment_method' => $paymentMethod->id,
                'confirm' => true,
                'usage' => 'off_session',
                'payment_method_types' => ['us_bank_account'],
                'mandate_data' => [
                    'customer_acceptance' => [
                        'type' => 'online',
                        'online' => [
                            'ip_address' => $request ? $request->ip() : request()->ip(),
                            'user_agent' => $request ? $request->userAgent() : request()->userAgent(),
                        ],
                    ],
                ],
            ]);

            \Log::info("FC SetupIntent created: " . $setupIntent->id . ", Status: " . $setupIntent->status);

            // Ensure the PaymentMethod is now attached to the Customer
            $paymentMethod = PaymentMethod::retrieve($paymentMethod->id);
            if ($paymentMethod->customer != $customerId) {
                \Log::warning("FC PaymentMethod not attached to Customer after SetupIntent");
            }

            return [
                'payment_method' => $paymentMethod,
                'setup_intent' => $setupIntent,
            ];
        } catch (ApiErrorException $e) {
            \Log::error("Stripe attachUsBankFromFc error: " . $e->getMessage());
            throw new \Exception("Failed to verify bank account: " . $e->getMessage());
        }
    }

    /**
     * Human-friendly summary for a us_bank_account PaymentMethod.
     */
    public function bankAccountInfo($paymentMethod)
    {
        $ub = $paymentMethod->us_bank_account ?? null;
        if (!$ub) {
            return ['bank_name' => null, 'account_type' => 'Checking', 'last4' => null, 'routing_number' => null];
        }

        return [
            'bank_name' => $ub->bank_name ?? null,
            'account_type' => ucfirst($ub->account_type ?? 'checking'),
            'last4' => $ub->last4 ?? null,
            'routing_number' => $ub->routing_number ?? null,
        ];
    }


    /**
     * Create a PaymentIntent for ACH payment
     */
    public function createPaymentIntent($customerId, $paymentMethodId, $amount, $currency = 'usd', $description = '', $idempotencyKey = null)
    {
        try {
            \Log::info("Creating PaymentIntent for customer: $customerId, amount: $amount" . ($idempotencyKey ? ", idem_key: $idempotencyKey" : ''));

            $paymentMethod = $this->retrievePaymentMethod($paymentMethodId);
            if ($paymentMethod->customer != $customerId) {
                throw new \Exception("PaymentMethod {$paymentMethodId} is not attached to Customer {$customerId}");
            }

            $params = [
                'amount' => $amount, // Amount is already in cents
                'currency' => $currency,
                'customer' => $customerId,
                'payment_method' => $paymentMethodId,
                'confirm' => true, // ✅ MUST be true for off_session
                'off_session' => true, // ✅ Required for ACH (user not present)
                'capture_method' => 'automatic', // ✅ Auto-capture when funds clear
                'payment_method_types' => ['us_bank_account'],
                'description' => $description,
            ];

            // Idempotency key prevents duplicate PaymentIntents when multiple code
            // paths (immediate charge + webhook) try to charge the same subscription.
            $options = $idempotencyKey ? ['idempotency_key' => $idempotencyKey] : [];
            if ($idempotencyKey) {
                $params['metadata'] = array_merge($params['metadata'] ?? [], ['idempotency_key' => $idempotencyKey]);
            }

            $paymentIntent = PaymentIntent::create($params, $options);

            \Log::info("PaymentIntent created: " . $paymentIntent->id);
            return $paymentIntent;

        } catch (ApiErrorException $e) {
            \Log::error("Stripe createPaymentIntent error: " . $e->getMessage());
            throw new \Exception("Failed to create PaymentIntent: " . $e->getMessage());
        }
    }

    /**
     * Retrieve a PaymentMethod
     */
    public function retrievePaymentMethod($paymentMethodId)
    {
        try {
            return PaymentMethod::retrieve($paymentMethodId);
        } catch (ApiErrorException $e) {
            \Log::error("Error retrieving payment method: " . $e->getMessage());
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Retrieve a SetupIntent
     */
    public function retrieveSetupIntent($setupIntentId)
    {
        try {
            return SetupIntent::retrieve($setupIntentId);
        } catch (ApiErrorException $e) {
            \Log::error("Error retrieving setup intent: " . $e->getMessage());
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Cancel a PaymentIntent in Stripe
     */
    public function cancelPaymentIntent($paymentIntentId)
    {
        try {
            $paymentIntent = PaymentIntent::retrieve($paymentIntentId);
            if ($paymentIntent->status !== 'canceled') {
                $paymentIntent->cancel();
            }
            return $paymentIntent;
        } catch (ApiErrorException $e) {
            \Log::error("Stripe cancelPaymentIntent error: " . $e->getMessage());
            throw new \Exception("Failed to cancel PaymentIntent: " . $e->getMessage());
        }
    }

    /**
     * Detach a PaymentMethod from a Customer
     */
    public function detachPaymentMethod($paymentMethodId, $customerId)
    {
        try {
            $paymentMethod = PaymentMethod::retrieve($paymentMethodId);
            if ($paymentMethod->customer === $customerId) {
                $paymentMethod->detach();
            }
            return $paymentMethod;
        } catch (ApiErrorException $e) {
            \Log::error("Stripe detachPaymentMethod error: " . $e->getMessage());
            throw new \Exception("Failed to detach PaymentMethod: " . $e->getMessage());
        }
    }
    /**
     * Create a new PaymentIntent for subscription renewal with new amount
     */
    public function createRenewalPaymentIntent($customerId, $paymentMethodId, $amount, $currency = 'usd', $description = '')
    {
        try {
            \Log::info("Creating renewal PaymentIntent for customer: $customerId, amount: $amount");

            $paymentMethod = $this->retrievePaymentMethod($paymentMethodId);
            if ($paymentMethod->customer != $customerId) {
                throw new \Exception("PaymentMethod {$paymentMethodId} is not attached to Customer {$customerId}");
            }

            $paymentIntent = PaymentIntent::create([
                'amount' => $amount,
                'currency' => $currency,
                'customer' => $customerId,
                'payment_method' => $paymentMethodId,
                'confirm' => true,
                'off_session' => true,
                'capture_method' => 'automatic',
                'payment_method_types' => ['us_bank_account'],
                'description' => $description,
            ]);

            \Log::info("Renewal PaymentIntent created: " . $paymentIntent->id);
            return $paymentIntent;

        } catch (ApiErrorException $e) {
            \Log::error("Stripe createRenewalPaymentIntent error: " . $e->getMessage());
            throw new \Exception("Failed to create renewal PaymentIntent: " . $e->getMessage());
        }
    }

    /**
     * Check if PaymentMethod is attached to customer
     */
    public function isPaymentMethodAttached($paymentMethodId, $customerId)
    {
        try {
            $paymentMethod = $this->retrievePaymentMethod($paymentMethodId);
            return $paymentMethod->customer === $customerId;
        } catch (\Exception $e) {
            \Log::error("Error checking PaymentMethod attachment: " . $e->getMessage());
            return false;
        }
    }
}