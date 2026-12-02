<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Referral;
use App\Models\User;

class ReferralInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $referral;
    public $referringArtist;
    public $contactUsLink;
    public $isFollowUp;

    public function __construct(Referral $referral, User $referringArtist, bool $isFollowUp = false)
    {
        $this->referral = $referral;
        $this->referringArtist = $referringArtist;
        $this->isFollowUp = $isFollowUp;
        $this->contactUsLink = route('public.artist.contact-us') . '?usertype=artist';
    }

    public function build()
    {
        // $daysLeft = $this->referral->expires_at
        //     ? now('America/Los_Angeles')->diff($this->referral->expires_at->timezone('America/Los_Angeles'))->days
        //     : 5;
        $daysLeft = 5;

        if ($this->referral->expires_at) {
            $now = now('America/Los_Angeles');
            $expiresAt = $this->referral->expires_at->timezone('America/Los_Angeles');
            $diffInHours = $now->diffInHours($expiresAt, false);

            if ($diffInHours <= 0) {
                $daysLeft = 0;
            } else {
                $daysLeft = (int) ceil($diffInHours / 24);
            }
        }
        // $hoursLeft = $this->referral->expires_at
        //     ? now()->diffInHours($this->referral->expires_at)
        //     : 120; // 5 days * 24 hours

        // $daysLeft = ceil($hoursLeft / 24); // Round up partial days

        $subject = $this->isFollowUp
            ? 'Reminder: Join TattooMe - You\'ve Been Referred by ' . $this->referringArtist->name
            : 'Join TattooMe - You\'ve Been Referred by ' . $this->referringArtist->name;

        return $this->subject($subject)
                    ->view('emails.referral_invitation')
                    ->with([
                        'daysLeft' => $daysLeft,
                        //'daysLeft' => max(0, $daysLeft), // Ensure never negative
                        'isFollowUp' => $this->isFollowUp,
                    ]);
    }
}