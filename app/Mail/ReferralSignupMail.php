<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\Referral;

class ReferralSignupMail extends Mailable
{
    use Queueable, SerializesModels;

    public $referral;
    public $referringArtist;
    public $referredArtist;
    public $salesPersonEmail;
    public $adminEmail;

    public function __construct(
        Referral $referral,
        User $referringArtist,
        User $referredArtist,
        ?string $salesPersonEmail = null,
        ?string $adminEmail = null
    ) {
        $this->referral = $referral;
        $this->referringArtist = $referringArtist;
        $this->referredArtist = $referredArtist;
        $this->salesPersonEmail = $salesPersonEmail;
        $this->adminEmail = $adminEmail;
    }

    public function build()
    {
        $mail = $this->subject('Your Referred Artist Has Joined TattooMe!')
                     ->view('emails.referral_signup_referring_artist');

        if ($this->salesPersonEmail) {
            $mail->cc($this->salesPersonEmail);
        }
        if ($this->adminEmail) {
            $mail->cc($this->adminEmail);
        }

        return $mail;
    }
}