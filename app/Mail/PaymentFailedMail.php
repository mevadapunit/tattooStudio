<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentFailedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $failureLog;
    public $emailNumber; // 1 = first failure, 2 = final warning

    public function __construct($user, $failureLog, $emailNumber = 1)
    {
        $this->user = $user;
        $this->failureLog = $failureLog;
        $this->emailNumber = $emailNumber;
    }

    public function envelope(): Envelope
    {
        if ($this->emailNumber == 1) {
            $subject = "Payment Failed — Please Retry Your {$this->failureLog->plan_name} Subscription";
        } elseif ($this->emailNumber == 2) {
            $subject = "Final Notice — Retry Your Payment or Services Will Be Stopped";
        } else {
            $subject = "FINAL NOTICE — Your Services Have Been Stopped";
        }

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment_failed',
            with: [
                'user' => $this->user,
                'failureLog' => $this->failureLog,
                'emailNumber' => $this->emailNumber,
            ]
        );
    }
}