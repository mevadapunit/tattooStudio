<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\ArtistData;

class BbpExpirationReminder extends Mailable
{
    use Queueable, SerializesModels;

    public $artistName;
    public $expirationDate;
    public $daysLeft;
    public $renewalUrl;

    public function __construct(ArtistData $artistData)
    {
        $expirationDate = \Carbon\Carbon::parse($artistData->bbp_expiration);

        $this->artistName = $artistData->user->name ?? 'Artist';
        $this->expirationDate = $expirationDate->format('m-d-Y'); // Format as MM-DD-YYYY here
        $this->daysLeft = now('America/Los_Angeles')->diffInDays(
            $expirationDate->timezone('America/Los_Angeles')
        );
        $this->renewalUrl = route('artists.profile');
    }

    public function build()
    {
        return $this->subject('Reminder: Your BBP Certification is Expiring Soon')
            ->markdown('admin.email.bbp_expiration_reminder');
    }
}