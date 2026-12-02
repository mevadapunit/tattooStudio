<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Services;

use App\Domain\Bookings\Enums\ReviewRequestResult;
use App\Domain\Bookings\Enums\ReviewStatus;
use App\Domain\Bookings\Mail\BookingMail;
use App\Domain\Bookings\Mail\MailComposer;
use App\Domain\Bookings\Support\Mailbox;
use App\Models\Appointment;
use App\Models\PaymentModel;
use App\Models\Spa\Reviews\CustomerReview;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * Asks customers to review a finished tattoo: one request per job (appointment marked done, or a
 * same-day walk-in paid in full), so marking done twice never sends a second email. The link
 * carries a random token; only its SHA-256 is stored.
 */
final class ReviewRequests
{
    public const LINK_DAYS = 30;

    private const TZ = 'America/Los_Angeles';

    public function __construct(private readonly Mailer $mailer, private readonly LoggerInterface $log) {}

    public function forAppointment(Appointment $appointment): ReviewRequestResult
    {
        if (! $appointment->artist_id || ! $appointment->completed_at) {
            return ReviewRequestResult::Skipped;
        }

        return $this->create((int) $appointment->artist_id, $appointment->user_id ? (int) $appointment->user_id : null, $appointment->design_name, appointmentId: (int) $appointment->id);
    }

    /** Same-day walk-in paid at the counter (no appointment): paid in full = tattoo done. */
    public function forPayment(PaymentModel $payment): ReviewRequestResult
    {
        if (! $payment->artist_id || $payment->appointment_id) {
            return ReviewRequestResult::Skipped;
        }
        if ((float) $payment->price - (float) ($payment->deposit_total ?? 0) > 0.009) {
            return ReviewRequestResult::Skipped;
        }

        $customerId = $payment->customer_id ? (int) $payment->customer_id : null;

        return $this->create((int) $payment->artist_id, $customerId, $payment->design ?? null, paymentId: (int) $payment->id);
    }

    /** Admin "Resend": a new link (30 more days); only while the request is still waiting. */
    public function resend(CustomerReview $review): ?string
    {
        if ($review->status() !== ReviewStatus::Waiting || ! $review->email) {
            return $review->submitted_at ? 'The customer already left a review.' : ($review->skip_reason ? 'This customer has no email address.' : 'This review link has expired.');
        }
        $token = $this->newToken();
        $review->forceFill(['token_hash' => CustomerReview::hashToken($token), 'expires_at' => now()->addDays(self::LINK_DAYS), 'reminded_at' => now()])->save();

        return $this->email($review, $token) ? null : "The email couldn't be sent. Please try again in a minute.";
    }

    private function create(int $artistId, ?int $customerId, ?string $designName, ?int $appointmentId = null, ?int $paymentId = null): ReviewRequestResult
    {
        $exists = CustomerReview::query()->when($appointmentId, fn ($q) => $q->where('appointment_id', $appointmentId), fn ($q) => $q->where('payment_id', $paymentId))->exists();
        if ($exists) {
            return ReviewRequestResult::Exists;
        }
        $customer = $customerId ? User::find($customerId) : null;
        $email = $customer && Mailbox::deliverable($customer->email) ? (string) $customer->email : null;
        $token = $email ? $this->newToken() : null;
        try {
            $review = CustomerReview::create([
                'artist_id' => $artistId,
                'customer_id' => $customerId,
                'appointment_id' => $appointmentId,
                'payment_id' => $paymentId,
                'email' => $email,
                'customer_name' => $this->displayName($customer),
                'design_name' => $designName,
                'token_hash' => $token ? CustomerReview::hashToken($token) : null,
                'skip_reason' => $email ? null : CustomerReview::SKIP_NO_EMAIL,
                'requested_at' => now(),
                'expires_at' => now()->addDays(self::LINK_DAYS),
            ]);
        } catch (QueryException $e) {
            // Two "done" clicks racing: the unique index lets only one through.
            if (str_contains($e->getMessage(), 'Duplicate')) {
                return ReviewRequestResult::Exists;
            }
            throw $e;
        }
        if (! $token) {
            return ReviewRequestResult::NoEmail;
        }
        $this->email($review, $token);

        return ReviewRequestResult::Sent;
    }

    /** The tattoo's date for the email / review page: the session, else when it was done or paid. */
    public function tattooDate(CustomerReview $review): Carbon
    {
        if ($review->appointment_id) {
            $a = Appointment::find($review->appointment_id, ['start_datetime', 'completed_at']);
            if ($a?->start_datetime) {
                return Carbon::parse($a->start_datetime->format('Y-m-d H:i:s'), self::TZ);
            }
            if ($a?->completed_at) {
                return Carbon::parse($a->completed_at)->timezone(self::TZ);
            }
        }
        if ($review->payment_id && ($date = PaymentModel::whereKey($review->payment_id)->value('date'))) {
            return Carbon::parse($date, self::TZ);
        }

        return $review->requested_at->copy()->timezone(self::TZ);
    }

    public static function url(string $token): string
    {
        return url('/review/'.$token);
    }

    private function email(CustomerReview $review, string $token): bool
    {
        $artist = User::find($review->artist_id);
        $artistName = (string) ($artist?->name ?: 'your artist');
        $url = self::url($token);
        $days = max(1, (int) round(now()->diffInSeconds($review->expires_at, false) / 86400));
        $e = MailComposer::e(...);
        $a = $e($artistName);
        $stars = implode('', array_map(
            fn (int $n) => '<a href="'.$e("{$url}?rating={$n}").'" title="'.$n.' star'.($n > 1 ? 's' : '').'" style="display:inline-block;padding:0 5px;font-size:38px;line-height:1;color:#f5a623;text-decoration:none">&#9733;</a>',
            [1, 2, 3, 4, 5],
        ));
        $html = (new MailComposer)
            ->p('Hi '.$e($this->firstName($review->customer_name)).',')
            ->p("Thanks for getting tattooed with <strong>{$a}</strong>. Tap a star to tell {$a} how it went.")
            ->raw('<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 6px"><tr><td align="center">'.$stars.'</td></tr><tr><td align="center" style="padding-top:6px;font-size:12px;color:#71717a">Tap a star</td></tr></table>')
            ->rows([['Design', $review->design_name], ['Date', $this->tattooDate($review)->format('M j, Y')]], 'Your tattoo')
            ->button($url, 'Leave a review')
            ->small("Only {$a} sees your review. It isn't posted anywhere public.")
            ->small("This link works for {$days} days. No account or password needed.")
            ->render('Your review', "How was your tattoo with {$artistName}?", "Tap a star to tell {$artistName} how it went. Only {$artistName} sees your review.");
        try {
            $this->mailer->to((string) $review->email)->send(new BookingMail("How was your tattoo with {$artistName}?", $html, 'bookings.review_request'));

            return true;
        } catch (\Throwable $ex) {
            $this->log->error("Bookings: review email for #{$review->id} not sent - ".$ex->getMessage());

            return false;
        }
    }

    private function newToken(): string
    {
        return Str::random(43);
    }

    private function displayName(?User $user): string
    {
        if (! $user) {
            return 'Customer';
        }
        $name = trim((string) $user->name);

        return $name !== '' && $name !== $user->email ? $name : (string) Str::of((string) $user->email)->before('@');
    }

    private function firstName(string $name): string
    {
        return preg_split('/\s+/', trim($name))[0] ?: 'there';
    }
}
