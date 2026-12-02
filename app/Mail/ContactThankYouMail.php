<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContactThankYouMail extends Mailable
{
    use Queueable, SerializesModels;

    // Define the property
    public $name;

    // Pass the data in the constructor
    public function __construct($name)
    {
        $this->name = $name;
    }

    // Build the email
    public function build()
    {
        return $this->subject('Thank You for Contacting Us')
                    ->view('emails.contact_thankyou');
    }
}