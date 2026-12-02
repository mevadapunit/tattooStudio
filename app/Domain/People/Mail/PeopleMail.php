<?php

declare(strict_types=1);

namespace App\Domain\People\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** People-area emails (artist request decisions); the HTML is built by PeopleMailer (wording from tattoome-next). */
final class PeopleMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly string $mailSubject, public readonly string $htmlBody, public readonly string $template) {}

    public function build(): self
    {
        return $this->subject($this->mailSubject)->html($this->htmlBody);
    }
}
