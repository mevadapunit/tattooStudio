<?php
// app/Mail/ConventionApprovedMail.php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ConventionApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $convention;

    public function __construct($convention)
    {
        $this->convention = $convention;
    }

    public function build()
    {
        return $this->subject('Your Convention is Live!')
                    ->view('emails.convention-approved')
                    ->with(['convention' => $this->convention]);
    }
}