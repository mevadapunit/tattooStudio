<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\ConventionSubmission;

class ConventionAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public $submission;

    public function __construct(ConventionSubmission $submission)
    {
        $this->submission = $submission;
    }

    public function build()
    {
        $mail = $this->subject('New Convention Submission')
            ->view('emails.convention_admin')
            ->with(['submission' => $this->submission]);

        // Attach the event banner if it exists
        if (!empty($this->submission->vEventBanner)) {
            $bannerPath = public_path('storage/' . $this->submission->vEventBanner);
            if (file_exists($bannerPath)) {
                $mail->attach($bannerPath, [
                    'as' => 'Event Banner',
                    'mime' => mime_content_type($bannerPath),
                ]);
            }
        }

        // Attach all event images -Not Required for now temporrary commented 
        /*if ($this->submission->eventImages->count() > 0) {
            foreach ($this->submission->eventImages as $image) {
                $imagePath = public_path('storage/' . $image->vImagePath);
                if (file_exists($imagePath)) {
                    $mail->attach($imagePath, [
                        'as' => $image->vImageName,
                        'mime' => mime_content_type($imagePath),
                    ]);
                }
            }
        }*/

        return $mail;
    }
}