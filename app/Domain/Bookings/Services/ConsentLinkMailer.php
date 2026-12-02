<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Services;

use App\Domain\Bookings\Mail\BookingMail;
use App\Domain\Bookings\Mail\MailComposer;
use App\Models\Appointment;
use App\Models\ArtistData;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Carbon;
use Psr\Log\LoggerInterface;

/**
 * Emails the informed consent & medical history link for a quote: a signed link that expires
 * (ConsentLinks), wording from tattoome-next's consentLinkEmail. Same subject as the Blade mail.
 */
final class ConsentLinkMailer
{
    public function __construct(
        private readonly ConsentLinks $links,
        private readonly Mailer $mailer,
        private readonly LoggerInterface $log,
    ) {}

    /** The signed link for a quote (valid until well after its latest appointment). */
    public function urlFor(Quote $quote): string
    {
        return $this->links->url((int) $quote->id, $this->links->daysFor($this->sessionStart($quote)));
    }

    /** Sends the link to `$to` (defaults to the quote's customer). Returns false when the mail failed. */
    public function send(Quote $quote, ?string $identifier = null, ?string $to = null): bool
    {
        $customer = User::find($quote->user_id);
        $artist = User::find($quote->artist_id);
        $to ??= $customer?->email;
        if (! $to || ! $artist) {
            return false;
        }
        $identifier ??= Appointment::where('quote_id', $quote->id)->latest('id')->value('appointment_identifier');
        $days = $this->links->daysFor($this->sessionStart($quote));
        $url = $this->links->url((int) $quote->id, $days);

        $e = MailComposer::e(...);
        $artistName = (string) ($artist->name ?: 'your artist');
        $shopEmail = ArtistData::where('artist_id', $artist->id)->value('shop_email') ?: $artist->email;
        $phone = $this->phone($artist->phone ?? null);
        $contact = 'Questions? Contact '.$e($artistName).($phone ? ' at '.$e($phone) : '').($shopEmail ? ' · '.$e($shopEmail) : '').'.';
        $name = $customer && $customer->name && $customer->name !== $customer->email ? $customer->name : 'there';

        $html = (new MailComposer)
            ->p('Hi '.$e($name).',')
            ->p('Before your tattoo session with <strong>'.$e($artistName).'</strong>, please complete the informed consent and medical history form. It takes about 3 minutes; have a photo ID handy.')
            ->rows([['Appointment ID', $identifier ? "#{$identifier}" : null], ['Artist', $artistName]], 'Form details')
            ->button($url, 'Submit your tattoo form')
            ->callout("You can fill it in any time before your appointment. This secure link works until you submit the form (up to <strong>{$days} days</strong>). If it stops working, ask ".$e($artistName)." to send it again: it's the same form.", 'warning', 'Fill it in before your appointment')
            ->small($contact)
            ->render('Action required', 'Informed consent & medical history', "About 3 minutes to complete before your session with {$artistName}. The link is valid for {$days} days.");

        $subject = 'TATTOO INFORMED CONSENT & MEDICAL HISTORY'.($identifier ? " – Appointment ID: #{$identifier}" : '');
        try {
            $this->mailer->to($to)->send(new BookingMail($subject, $html, 'bookings.consent_link'));
        } catch (\Throwable $e) {
            $this->log->error("Bookings: consent link for quote #{$quote->id} not sent - ".$e->getMessage());

            return false;
        }

        return true;
    }

    private function sessionStart(Quote $quote): ?Carbon
    {
        $start = Appointment::where('quote_id', $quote->id)->latest('id')->value('start_datetime');

        return $start ? Carbon::parse($start, 'America/Los_Angeles') : null;
    }

    private function phone(?string $phone): ?string
    {
        $d = preg_replace('/\D/', '', (string) $phone);

        return strlen((string) $d) === 10 ? sprintf('(%s) %s-%s', substr($d, 0, 3), substr($d, 3, 3), substr($d, 6)) : ($phone ?: null);
    }
}
