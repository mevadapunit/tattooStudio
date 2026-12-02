<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Exceptions\BillingFailure;
use App\Domain\Billing\Services\RetryLinks;
use App\Mail\PaymentFailedMail;
use App\Mail\PaymentLinkMail;
use App\Models\SubscriptionFailureLog;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Admin › Billing logs › a failed payment: re-send the failed-payment email or a retry link.
 * Each send issues a fresh 48-hour link that replaces the earlier ones.
 */
final class NotifyFailedPayment
{
    public function __construct(private readonly RetryLinks $links) {}

    public function email(SubscriptionFailureLog $log): string
    {
        $user = $this->open($log);
        if ($log->retry_allowed) {
            $this->links->issue($log);
        }
        $this->send(fn () => Mail::to($user->email)->send(new PaymentFailedMail($user, $log->fresh(), 1)));
        $log->update(['email_sent' => true, 'email_sent_at' => now('America/Los_Angeles')]);

        return "Failed-payment email sent to {$user->email}.";
    }

    public function link(SubscriptionFailureLog $log): string
    {
        $user = $this->open($log);
        if (! $log->retry_allowed) {
            throw BillingFailure::invalid("Retry isn't allowed for this failure. The artist needs to update their bank details.");
        }
        $this->links->issue($log);
        $this->send(fn () => Mail::to($user->email)->send(new PaymentLinkMail($user, $log->fresh())));
        $log->update(['email_sent' => true, 'email_sent_at' => now('America/Los_Angeles')]);

        return "Retry link sent to {$user->email}. It expires in 48 hours.";
    }

    private function open(SubscriptionFailureLog $log): User
    {
        if ($this->links->isClosed($log)) {
            throw BillingFailure::invalid('This payment is '.strtolower((string) $log->status).' — no email is needed.');
        }
        $user = User::find($log->user_id);
        if (! $user || ! $user->email) {
            throw BillingFailure::notFound('The artist');
        }

        return $user;
    }

    private function send(callable $mail): void
    {
        try {
            $mail();
        } catch (Throwable $e) {
            Log::error('Billing email failed: '.$e->getMessage());
            throw BillingFailure::invalid("The email couldn't be queued. Please try again later.");
        }
    }
}
