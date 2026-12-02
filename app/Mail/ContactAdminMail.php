<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContactAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public $data;

    // Pass the data to the constructor
    public function __construct($data)
    {
        $this->data = $data;
    }

    public function build()
    {
        
        return $this->subject('New Contact Form Submission')
                    ->view('emails.contact_admin')
                    ->with(['data' => $this->data]);
    }
}