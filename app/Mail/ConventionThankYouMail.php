<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Carbon\Carbon;

class ConventionThankYouMail extends Mailable
{
    use Queueable, SerializesModels;

    public $convention;

    public function __construct($convention)
    {
        $this->convention = $convention;
    }

    public function build()
    {
        return $this->subject('Thank You for Your Convention Submission - TattooMe')
                    ->view('emails.convention_thankyou')
                    ->with([
                        'name' => $this->convention->vContactPerson,
                        'eventName' => $this->convention->vEventName,
                        'startDate' => Carbon::parse($this->convention->dEventStartDate)
                            ->timezone('America/Los_Angeles')
                            ->format('m/d/Y'),
                        'endDate' => Carbon::parse($this->convention->dEventEndDate)
                            ->timezone('America/Los_Angeles')
                            ->format('m/d/Y'),
                        'location' => $this->convention->vEventLocationName ?? $this->convention->vCity,
                    ]);
    }
}