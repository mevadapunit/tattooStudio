<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Bookings emails (consent link, review request); the HTML comes from MailComposer. */
final class BookingMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly string $mailSubject, public readonly string $htmlBody, public readonly string $template) {}

    public function build(): self
    {
        return $this->subject($this->mailSubject)->html($this->htmlBody);
    }
}
