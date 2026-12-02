<?php

namespace App\Mail;

use App\Models\SubscriptionFailureLog;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $failureLog;

    public function __construct(User $user, SubscriptionFailureLog $failureLog)
    {
        $this->user = $user;
        $this->failureLog = $failureLog;
    }

    public function build()
    {
        return $this->subject('Reminder: Your ' . $this->failureLog->plan_name . ' Payment Needs Attention')
            ->view('emails.payment_reminder')
            ->with([
                'user' => $this->user,
                'failureLog' => $this->failureLog,
            ]);
    }
}