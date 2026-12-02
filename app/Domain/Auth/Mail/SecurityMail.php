<?php

declare(strict_types=1);

namespace App\Domain\Auth\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Sign-in and security emails; the HTML is built by AuthMailer (wording from tattoome-next). */
final class SecurityMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly string $mailSubject, public readonly string $htmlBody, public readonly string $template) {}

    public function build(): self
    {
        return $this->subject($this->mailSubject)->html($this->htmlBody);
    }
}
