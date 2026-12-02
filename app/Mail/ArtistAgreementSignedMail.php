<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ArtistAgreementSignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $agreement;
    public $type;
    public $subject;

    public function __construct($agreement, $type, $subject)
    {
        $this->agreement = $agreement;
        $this->type = $type;
        $this->subject = $subject;
    }

    public function build()
    {
        $pdfPath = storage_path('app/public/' . $this->agreement->agreement_pdf);

        $email = $this->view('admin.email.agreement-email')
            ->subject($this->subject)
            ->with([
                'agreement' => $this->agreement,
                'type' => $this->type,
                'artist_name' => $this->agreement->artist_name,
                'pdfPath' => asset('storage/' . $this->agreement->agreement_pdf),
            ]);

        // Attach PDF if exists
        if (file_exists($pdfPath)) {
            $email->attach($pdfPath, [
                'as' => 'Artist_License_Agreement_' . $this->agreement->artist_name . '.pdf',
                'mime' => 'application/pdf',
            ]);
        }

        return $email;
    }
}