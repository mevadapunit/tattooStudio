<?php

namespace App\Mail;

use App\Models\Subscription;
use App\Models\SubscriptionFailureLog;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentResolvedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $subscription;
    public $failureLog;

    public function __construct(User $user, Subscription $subscription, SubscriptionFailureLog $failureLog)
    {
        $this->user = $user;
        $this->subscription = $subscription;
        $this->failureLog = $failureLog;
    }

    public function build()
    {
        return $this->subject('Payment Issue Resolved - ' . $this->subscription->plan_name . ' Plan')
            ->view('emails.payment_resolved')
            ->with([
                'user' => $this->user,
                'subscription' => $this->subscription,
                'failureLog' => $this->failureLog,
            ]);
    }
}