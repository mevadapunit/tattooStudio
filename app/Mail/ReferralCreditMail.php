<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\Referral;

class ReferralCreditMail extends Mailable
{
    use Queueable, SerializesModels;

    public $referral;
    public $referringArtist;
    public $referredArtist;
    public $isForReferringArtist;

    public function __construct(Referral $referral, User $referringArtist, User $referredArtist, bool $isForReferringArtist)
    {
        $this->referral = $referral;
        $this->referringArtist = $referringArtist;
        $this->referredArtist = $referredArtist;
        $this->isForReferringArtist = $isForReferringArtist;
    }

    public function build()
    {
        if ($this->isForReferringArtist) {
            return $this->subject('You Earned a $25 Credit for Your Referral!')
                ->view('emails.referral_credit_referring_artist');
        }else {
            return $this->subject('Thank You for Signing Up with a Referral!')
                ->view('emails.referral_credit_referred_artist');
        }
    }
}