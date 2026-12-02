<?php
// app/Mail/AdvertiseAdminMail.php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdvertiseAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function build()
    {
        return $this->subject('New Advertise Request Submitted')
                    ->view('admin.email.advertise-admin')
                    ->with(['data' => $this->data]);
    }
}