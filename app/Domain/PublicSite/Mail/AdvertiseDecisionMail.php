<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Tells the advertiser their request was approved or not accepted (tattoome-next advertiseDecisionEmail). */
final class AdvertiseDecisionMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly string $contactPerson, public readonly bool $approved) {}

    public function build(): self
    {
        $body = $this->approved
            ? 'Good news — your advertising request has been approved. Our team will be in touch with the next steps.'
            : "Thank you for your interest in advertising on TattooMe. Unfortunately we can't accept this request at the moment.";
        $extra = $this->approved ? '' : "<p style=\"color:#666;font-size:13px\">Plans change: you're welcome to submit a new request in the future.</p>";
        $heading = $this->approved ? 'Your request was approved' : 'An update on your request';

        return $this->subject($this->approved ? 'Your Advertise Request was Approved' : 'Your Advertise Request')
            ->html('<div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;color:#222">'
                .'<h2 style="margin:0 0 16px">'.e($heading).'</h2>'
                .'<p>Hi '.e($this->contactPerson).',</p><p>'.e($body).'</p>'.$extra
                .'<p>— The TattooMe team</p></div>');
    }
}
