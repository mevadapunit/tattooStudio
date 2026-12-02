<?php

namespace App\Mail;

use App\Models\ArtistAccountRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ArtistAccountRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public $request;
    public $type;

    public function __construct(ArtistAccountRequest $request, $type)
    {
        $this->request = $request;
        $this->type = $type;
    }

    public function build()
    {
        if ($this->type == 'new') {
            return $this->subject('New Artist Account Request - TattooMe')
                ->view('emails.artist-request-new')
                ->with([
                    'request' => $this->request
                ]);
        } elseif ($this->type == 'approved') {
            return $this->subject('Artist Account Request Approved - TattooMe')
                ->view('emails.artist-request-approved')
                ->with([
                    'request' => $this->request,
                    'tempPassword' => $this->generateTempPassword()
                ]);
        } elseif ($this->type == 'rejected') {
            return $this->subject('Artist Account Request - TattooMe')
                ->view('emails.artist-request-rejected')
                ->with([
                    'request' => $this->request
                ]);
        }
    }

    private function generateTempPassword()
    {
        return substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ1234567890'), 0, 8);
    }
}