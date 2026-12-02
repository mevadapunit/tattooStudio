<?php

namespace App\Mail;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SubscriptionRenewedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $subscription;

    public function __construct(User $user, Subscription $subscription)
    {
        $this->user = $user;
        $this->subscription = $subscription;
    }

    public function build()
    {
        return $this->subject('Subscription Renewed Successfully - ' . $this->subscription->plan_name)
                    ->view('emails.subscription_renewed')
                    ->with([
                        'user' => $this->user,
                        'subscription' => $this->subscription,
                    ]);
    }
}