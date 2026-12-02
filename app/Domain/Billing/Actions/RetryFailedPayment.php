<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\DTOs\RetryOutcome;
use App\Domain\Billing\Services\RetryLinks;
use App\Domain\Billing\Support\BillingRules;
use App\Models\SubscriptionFailureLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;
use Stripe\PaymentMethod;
use Stripe\SetupIntent;
use Stripe\Stripe;

/**
 * Retry a failed ACH payment (from the email link or the subscription page): checks the link,
 * the owner, a re-linked bank that still needs verification and stopped payments, then creates
 * a new Stripe PaymentIntent (test keys locally) and marks the failure "Retried".
 * Same rules as the Blade RetryPaymentController@process.
 */
final class RetryFailedPayment
{
    public function __construct(private readonly RetryLinks $links) {}

    /** Why this failure can't be retried now, or null when it can. */
    public function refusal(SubscriptionFailureLog $log, ?int $artistId): ?RetryOutcome
    {
        if ($log->status !== 'Pending') {
            return $log->status === 'Stopped'
                ? new RetryOutcome('not_allowed', 'Services have been stopped for this payment. Please subscribe again or contact support.')
                : new RetryOutcome('resolved', 'This payment has already been resolved or retried.');
        }
        if (! $log->retry_allowed) {
            return new RetryOutcome('not_allowed', 'Retry is not allowed for this account. Please update your bank details and contact support.');
        }
        if (! $artistId) {
            return new RetryOutcome('unauthenticated', 'Sign in to your artist account to retry this payment.');
        }
        if ((int) $log->user_id !== $artistId) {
            return new RetryOutcome('unauthorized', 'This payment belongs to a different artist account. Sign in with the account that received the email.');
        }
        if ($log->next_retry_at && now(BillingRules::TZ)->greaterThan($log->next_retry_at)) {
            return new RetryOutcome('expired', 'This retry link has expired. Ask TattooMe for a new one or update your bank details.');
        }
        if ((int) $log->attempt_number >= RetryLinks::MAX_ATTEMPTS) {
            return new RetryOutcome('not_allowed', 'Maximum retry attempts reached.');
        }

        return null;
    }

    public function handle(SubscriptionFailureLog $log, ?int $artistId): RetryOutcome
    {
        if ($refused = $this->refusal($log, $artistId)) {
            return $refused;
        }
        Stripe::setApiKey((string) config('services.stripe.secret'));

        $subscription = $log->subscription;
        if (! $subscription) {
            return new RetryOutcome('invalid', 'This retry is no longer valid.');
        }

        $achUpdateLog = DB::table('ach_update_history')->where('failure_log_id', $log->id)->orderBy('id', 'desc')->first()
            ?? DB::table('ach_update_history')->where('subscription_id', $subscription->id)->where('created_at', '>', $log->created_at)->orderBy('id', 'desc')->first();

        if ($achUpdateLog && $achUpdateLog->verification_status !== 'succeeded') {
            try {
                $freshIntent = SetupIntent::retrieve($achUpdateLog->setup_intent_id);
                if ($freshIntent->status === 'succeeded') {
                    DB::table('ach_update_history')->where('id', $achUpdateLog->id)->update([
                        'verification_status' => 'succeeded',
                        'verification_completed_at' => now(BillingRules::TZ),
                        'updated_at' => now(BillingRules::TZ),
                    ]);
                    $achUpdateLog->verification_status = 'succeeded';
                } elseif (isset($freshIntent->next_action->verify_with_microdeposits->hosted_verification_url)) {
                    Log::info("Retry blocked: ACH updated after failure, not verified - redirecting subscription #{$subscription->id}");

                    return new RetryOutcome('redirect', null, ['url' => $freshIntent->next_action->verify_with_microdeposits->hosted_verification_url]);
                } elseif ($achUpdateLog->verification_url) {
                    return new RetryOutcome('redirect', null, ['url' => $achUpdateLog->verification_url]);
                } else {
                    return new RetryOutcome('invalid', 'Your updated bank account is still pending verification. Please check your email for the verification link.');
                }
            } catch (\Exception $e) {
                Log::error('Retry: failed to check updated SetupIntent status - '.$e->getMessage());

                return new RetryOutcome('invalid', 'Unable to verify your updated bank account status right now. Please try again shortly.');
            }
        }

        if ($subscription->verification_required) {
            if ($subscription->verification_url && $subscription->setup_intent_id) {
                try {
                    $setupIntent = SetupIntent::retrieve($subscription->setup_intent_id);
                    if ($setupIntent->status === 'succeeded') {
                        $subscription->update(['verification_required' => false, 'verification_url' => null]);
                        Log::info("Retry: subscription #{$subscription->id} already verified on Stripe (webhook lag) — proceeding to charge");
                    } else {
                        Log::info("Retry: subscription #{$subscription->id} still needs verification — redirecting to Stripe");

                        return new RetryOutcome('redirect', null, ['url' => $subscription->verification_url]);
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to verify SetupIntent status for subscription #{$subscription->id}: ".$e->getMessage());

                    return new RetryOutcome('redirect', null, ['url' => $subscription->verification_url]);
                }
            } elseif ($subscription->setup_intent_id) {
                try {
                    $setupIntent = SetupIntent::retrieve($subscription->setup_intent_id);
                    if (isset($setupIntent->next_action->verify_with_microdeposits->hosted_verification_url)) {
                        $verificationUrl = $setupIntent->next_action->verify_with_microdeposits->hosted_verification_url;
                        $subscription->update(['verification_url' => $verificationUrl]);
                        Log::info("Retry: fetched fresh verification URL for subscription #{$subscription->id} — redirecting");

                        return new RetryOutcome('redirect', null, ['url' => $verificationUrl]);
                    }
                    if ($setupIntent->status === 'succeeded') {
                        $subscription->update(['verification_required' => false, 'verification_url' => null]);
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to re-check SetupIntent status for subscription #{$subscription->id}: ".$e->getMessage());
                }
            }
        }

        try {
            $pmIdToUse = ($achUpdateLog && $achUpdateLog->verification_status === 'succeeded')
                ? $achUpdateLog->new_payment_method_id
                : $subscription->ach_payment_method_id;

            $paymentMethod = PaymentMethod::retrieve($pmIdToUse);
            Log::info('Payment method status: '.($paymentMethod->status ?? 'unknown').', customer: '.($paymentMethod->customer ?? 'null'));

            if (! $paymentMethod->customer) {
                $status = $paymentMethod->status ?? null;
                if ($status === 'pending' || $status === 'succeeded') {
                    $customerPMs = PaymentMethod::all(['customer' => $subscription->stripe_customer_id, 'type' => 'us_bank_account']);
                    $foundAttached = false;
                    foreach ($customerPMs->data as $pm) {
                        if ($pm->id === $paymentMethod->id && $pm->customer) {
                            $foundAttached = true;
                            $subscription->update([
                                'ach_payment_method_id' => $pm->id,
                                'status' => 'Paid',
                                'verification_required' => 0,
                                'future_payments_stopped' => 0,
                                'is_plan_active' => 1,
                            ]);
                            $paymentMethod = $pm;
                            Log::info("Payment method synced successfully for subscription #{$subscription->id}");
                            break;
                        }
                    }
                    if (! $foundAttached) {
                        Log::warning("Retry blocked for failure log #{$log->id}: PaymentMethod {$subscription->ach_payment_method_id} not attached (status {$status})");

                        return new RetryOutcome('invalid', $status === 'pending'
                            ? 'Your bank account verification is pending. Please check your email for verification link from Stripe. After verification is complete, you can try again.'
                            : 'Payment method exists but is not attached to your account. Please contact support.');
                    }
                } else {
                    Log::warning("Retry blocked for failure log #{$log->id}: PaymentMethod {$subscription->ach_payment_method_id} not attached. Status: ".($status ?? 'unknown'));

                    return new RetryOutcome('invalid', 'Payment method is not attached. Status: '.($status ?? 'unknown').'. Please update your bank details.');
                }
            }

            if ($subscription->future_payments_stopped == 1) {
                Log::warning("Retry blocked for failure log #{$log->id}: Future payments stopped for subscription #{$subscription->id}");

                return new RetryOutcome('invalid', 'Payments have been stopped for this account. Please contact support to reactivate your subscription.');
            }

            $newIntent = PaymentIntent::create([
                'amount' => (int) round($log->payment_price * 100),
                'currency' => 'usd',
                'customer' => $log->stripe_customer_id,
                'payment_method' => $paymentMethod->id,
                'payment_method_types' => ['us_bank_account'],
                'confirm' => true,
                'off_session' => true,
            ]);

            $subscription->update(['payment_intent_id' => $newIntent->id]);
            Log::info("Manual retry triggered for failure log #{$log->id}, new intent {$newIntent->id}");
            $log->update(['status' => 'Retried']);

            return new RetryOutcome('processing', 'Your payment retry has been submitted successfully. ACH payments may take 6-7 business days to settle. You will receive a confirmation email once the payment is successfully processed or fails.', ['planName' => $log->plan_name]);
        } catch (ApiErrorException $e) {
            $err = $e->getError();
            $stripeCode = $err->decline_code ?? $err->code ?? null;
            $failureCode = null;
            foreach ([(string) $stripeCode, (string) ($err->message ?? '')] as $candidate) {
                if ($candidate !== '' && preg_match('/\bR\d{2}\b/i', $candidate, $m)) {
                    $failureCode = strtoupper($m[0]);
                    break;
                }
            }
            if (! $failureCode && ! empty($stripeCode)) {
                $failureCode = strtoupper(trim(preg_replace('/[^A-Za-z0-9]+/', '_', $stripeCode), '_'));
            }
            $codeInfo = $failureCode ? config("ach_failure_codes.{$failureCode}") : null;
            $reason = $codeInfo['reason'] ?? ($err->message ?? null);

            Log::error("Retry payment failed for failure log #{$log->id}: code=".($failureCode ?? 'N/A')." reason={$reason}");
            $log->update([
                'failure_code' => $failureCode ?? $log->failure_code,
                'failure_reason' => $reason ?? $log->failure_reason,
            ]);

            return new RetryOutcome('failed', $reason ? 'Payment retry failed: '.$reason : 'Payment retry failed. Please try again later or contact support.');
        } catch (\Exception $e) {
            Log::error("Retry payment failed for failure log #{$log->id}: ".$e->getMessage());

            return new RetryOutcome('failed', 'Payment retry failed. Please try again later or contact support.');
        }
    }
}
