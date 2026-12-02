<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $failureLog;

    public function __construct($user, $failureLog)
    {
        $this->user = $user;
        $this->failureLog = $failureLog;
    }

    public function build()
    {
        return $this->subject('Payment Retry Link')
                    ->view('emails.payment_link')
                    ->with([
                        'user' => $this->user,
                        'failureLog' => $this->failureLog,
                    ]);
    }
}