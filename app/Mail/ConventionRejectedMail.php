<?php
// app/Mail/ConventionRejectedMail.php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ConventionRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $convention;
    public $reason;

    public function __construct($convention, $reason)
    {
        $this->convention = $convention;
        $this->reason = $reason;
    }

    public function build()
    {
        return $this->subject('Convention Submission Update')
                    ->view('emails.convention-rejected')
                    ->with([
                        'convention' => $this->convention,
                        'reason' => $this->reason,
                    ]);
    }
}