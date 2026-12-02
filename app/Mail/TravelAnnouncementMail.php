<?php

namespace App\Mail;

use App\Models\TravelDestination;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TravelAnnouncementMail extends Mailable
{
    use Queueable, SerializesModels;

    public $travel;
    public $artist;
    public $customer;

    public function __construct(TravelDestination $travel, User $artist, User $customer)
    {
        $this->travel = $travel;
        $this->artist = $artist;
        $this->customer = $customer;
    }

    public function build()
    {
        $fullAddress = $this->travel->address .
                      ($this->travel->address_line_2 ? ' ' . $this->travel->address_line_2 : '') .
                      ', ' . $this->travel->city .
                      ', ' . $this->travel->state .
                      ' ' . $this->travel->zip_code .
                      ', ' . $this->travel->country;


        // $bookingUrl = route('customer.tatto-quotes.create', [
        //     'artist' => $this->artist->username
        // ]);
        $bookingUrl = route('customerLogin') . '?redirect=' . urlencode(
            route('tatto-quotes.create') . '?artist=' . urlencode($this->artist->username)
        );
        
        // If Travel Pass
        // $bookingLink = route('customerLogin') . '?redirect=' . urlencode(
        //     route('tatto-quotes.create') . '?artist=' . urlencode($artist->username) . '&travel=' . $travel->id
        // );




        return $this->subject('Guest Spot Announcement: ' . $this->artist->name . ' is coming to ' . $this->travel->destination_name)
            ->view('emails.travel_announcement', [
                'artistName' => $this->artist->name,
                'destinationName' => $this->travel->destination_name,
                'address' => $fullAddress,
                'startDate' => $this->travel->start_date->format('F j, Y'),
                'endDate' => $this->travel->end_date->format('F j, Y'),
                'description' => $this->travel->description,
                'customerName' => $this->customer->name,
                
                'bookingLink' => $bookingUrl, 
             
                'artistProfileLink' => route('public.artists.show', $this->artist->username)
            ]);
    }
}