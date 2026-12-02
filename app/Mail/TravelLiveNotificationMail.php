<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TravelLiveNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $artist;
    public $travel;

    public function __construct($artist, $travel)
    {
        $this->artist = $artist;
        $this->travel = $travel;
    }

    public function build()
    {
        return $this->subject('Your Travel Banner is Going Live Today')
                    ->view('emails.travel_live_notification')
                    ->with([
                        'artistName' => $this->artist->name,
                        'destinationName' => $this->travel->destination_name,
                        'showOnDate' => \Carbon\Carbon::parse($this->travel->show_on_date)->format('F j, Y'),
                        'endDate' => \Carbon\Carbon::parse($this->travel->end_date)->format('F j, Y'),
                        // 'showOnDate' => $this->travel->show_on_date->format('F j, Y'),
                        // 'endDate' => $this->travel->end_date->format('F j, Y'),
                    ]);
    }
    
}