<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Subscription;

class BankVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subscription;
    public $verificationUrl;

    public function __construct(Subscription $subscription, $verificationUrl)
    {
        $this->subscription = $subscription;
        $this->verificationUrl = $verificationUrl;
    }

    public function build()
    {
        return $this->subject('Action Required: Verify Your Bank Account for TattooMe')
                    ->view('emails.bank_verification')
                    ->with([
                        'subscription' => $this->subscription,
                        'verificationUrl' => $this->verificationUrl,
                        'user' => $this->subscription->user,
                    ]);
    }
}