<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ArtistResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public $artist_name;
    public $mailsubject;
    public $resetUrl;

    public function __construct($artist_name, $mailsubject, $resetUrl)
    {   
        $this->artist_name = $artist_name;
        $this->mailsubject = $mailsubject;
        $this->resetUrl = $resetUrl;
    }

    public function build()
    {
        return $this->subject($this->mailsubject)
                    ->view('artists.auth.forget-password-template')
                    ->with([
                        'userdata' => $this->artist_name,
                        'resetUrl' => $this->resetUrl
                    ]);
    }
}
