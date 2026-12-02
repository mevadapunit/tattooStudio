<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ArtistRegisterSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public $artist_name;
    public $mailsubject;
    public $password;
    public $email;

    public function __construct($artist_name, $mailsubject, $password = null, $email = null)
    {
        $this->artist_name = $artist_name;
        $this->mailsubject = $mailsubject;
        $this->password = $password;
        $this->email = $email;
    }

    public function build()
    {
        return $this->subject($this->mailsubject)
                    ->view('artists.auth.register-success-template')
                    ->with([
                        'userdata' => $this->artist_name,
                        'password' => $this->password,
                        'userdata_email' => $this->email,
                    ]);
    }
}