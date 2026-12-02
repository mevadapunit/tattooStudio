<?php
// app/Mail/AdvertiseThankYouMail.php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdvertiseThankYouMail extends Mailable
{
    use Queueable, SerializesModels;

    public $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function build()
    {
        return $this->subject('Thank You for Submitting Your Advertise Request')
                    ->view('admin.email.advertise-thankyou')
                    ->with(['data' => $this->data]);
    }
}