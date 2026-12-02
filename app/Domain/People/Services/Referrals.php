<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\core\notification\NotificationInterface;
use App\Domain\Customer\Support\ShopTime;
use App\Domain\People\DTOs\ReferralData;
use App\Domain\People\Enums\ReferralStatus;
use App\Domain\People\Exceptions\CustomersFailure;
use App\Domain\People\Support\Phone;
use App\Helper\UserHelper;
use App\Mail\ReferralInvitationMail;
use App\Mail\ReferralSignupMail;
use App\Models\Referral;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Every referral state change in one place (the legacy app copied these rules into five
 * controllers): refer, edit, resend, delete, the email-link confirm / reject, and the referred
 * artist accepting or rejecting from their panel.
 *
 * `referrals.expires_at` is stored as shop wall-clock time and the model doesn't cast it, so it is
 * always parsed here with ShopTime before use.
 */
final class Referrals
{
    private const ROLE_LABEL = ['artist' => 'an Artist', 'admin' => 'an Admin', 'sales' => 'a Sales person'];

    public function __construct(private readonly NotificationInterface $notifications) {}

    public function isExpired(Referral $r): bool
    {
        return $this->effectiveStatus($r) === ReferralStatus::Expired;
    }

    /** Status shown to people: a lapsed Pending referral reads as Expired. */
    public function effectiveStatus(Referral $r): ReferralStatus
    {
        return ReferralStatus::effective($r->status, $r->getRawOriginal('expires_at') ?? $r->getAttributes()['expires_at'] ?? null);
    }

    public function create(User $artist, ReferralData $data): Referral
    {
        if (strcasecmp((string) $artist->email, $data->email) === 0) {
            throw CustomersFailure::conflict("You can't refer yourself.", ['email' => "That's your own email"]);
        }
        $this->assertReferable($data);

        $referral = new Referral;
        $referral->forceFill($data->columns() + [
            'artist_id' => $artist->id,
            'status' => ReferralStatus::Pending->value,
            'email_count' => 0,
            'credit' => 0,
            'expires_at' => ShopTime::now()->addDays(ReferralStatus::EXPIRY_DAYS)->format('Y-m-d H:i:s'),
        ])->save();
        $this->sendInvitation($referral, false);

        return $referral;
    }

    public function update(Referral $referral, ReferralData $data): void
    {
        if (! $this->effectiveStatus($referral)->isOpen()) {
            throw CustomersFailure::conflict('Only open referrals can be edited.');
        }
        $changed = strcasecmp((string) $referral->referred_email, $data->email) !== 0 || Phone::digits($referral->referred_phone) !== Phone::digits($data->phone);
        if ($changed) {
            $this->assertReferable($data, (int) $referral->id);
        }
        $referral->forceFill($data->columns())->save();
    }

    public function resend(Referral $referral): void
    {
        if ($referral->status !== ReferralStatus::Pending->value) {
            throw CustomersFailure::conflict('Only pending referrals can be re-sent.');
        }
        if ($this->isExpired($referral)) {
            throw CustomersFailure::conflict('This referral has expired.');
        }
        $this->sendInvitation($referral, true);
    }

    public function delete(Referral $referral): void
    {
        if ($this->effectiveStatus($referral)->earnedCredit()) {
            throw CustomersFailure::conflict('Referrals that earned credit are kept for your billing history.');
        }
        $referral->delete();
    }

    /** Email link "Accept referral": Pending → Confirmed (they still have to sign up). */
    public function confirm(Referral $referral): void
    {
        $this->assertAnswerable($referral);
        $referral->forceFill(['status' => ReferralStatus::Confirmed->value, 'confirmed_at' => ShopTime::now()->format('Y-m-d H:i:s')])->save();
    }

    /** Email link "Reject referral": Pending → Reject, then the next artist in line is invited. */
    public function reject(Referral $referral, ?User $by = null): void
    {
        $this->assertAnswerable($referral, allowConfirmed: $by !== null);
        $referral->forceFill(['status' => ReferralStatus::Reject->value] + ($by ? ['referred_user_id' => $by->id] : []))->save();
        $this->inviteNextQueued($referral);
    }

    /** The referred artist accepts in their panel (Incoming requests). */
    public function acceptIncoming(Referral $referral, User $artist): void
    {
        $this->assertAnswerable($referral, allowConfirmed: true);
        $this->linkNewArtist($referral, $artist);
    }

    /**
     * Pending/Confirmed → Accept for the artist who joined, other open referrals for the same person
     * expire, and the referrer (cc their sales rep or the admin) gets the signup email and a bell.
     */
    public function linkNewArtist(Referral $referral, User $artist): void
    {
        $referral->forceFill(['status' => ReferralStatus::Accept->value, 'referred_user_id' => $artist->id])->save();
        Referral::query()->whereKeyNot($referral->id)
            ->whereRaw('LOWER(referred_email) = ?', [strtolower((string) $referral->referred_email)])
            ->whereIn('status', [ReferralStatus::Pending->value, ReferralStatus::Confirmed->value])
            ->update(['status' => ReferralStatus::Expired->value]);

        $referrer = User::query()->find($referral->artist_id);
        if (! $referrer) {
            return;
        }
        $cc = $referrer->created_by ? User::query()->whereKey($referrer->created_by)->where('type', 'sales')->value('email') : null;
        $cc ??= User::query()->where('type', 'admin')->orderBy('id')->value('email');
        try {
            $mail = Mail::to($referrer->email);
            if ($cc) {
                $mail->cc($cc);
            }
            $mail->send(new ReferralSignupMail($referral, $referrer, $artist));
        } catch (\Throwable $e) {
            Log::warning('referral signup email not sent: '.$e->getMessage(), ['referral' => $referral->id]);
        }
        $this->notifications->createNotification([
            'receiver_id' => $referrer->id,
            'sender_id' => null,
            'title' => 'Referral Signup Notification',
            'message' => UserHelper::buildReferralSignupNotification($referral, $referrer, $artist),
            'eRead' => false,
            'created_at' => ShopTime::now(),
        ]);
    }

    /** Invitation (or reminder) email; failures are logged, never thrown. */
    public function sendInvitation(Referral $referral, bool $followUp): void
    {
        $referrer = User::query()->with('artistData')->find($referral->artist_id);
        if (! $referrer) {
            return;
        }
        try {
            // The mailable calls ->timezone() on expires_at, which the model leaves as a string.
            $mailable = clone $referral;
            $raw = $referral->getRawOriginal('expires_at') ?? $referral->getAttributes()['expires_at'] ?? null;
            $mailable->setAttribute('expires_at', $raw ? Carbon::parse($raw, ShopTime::TZ) : null);
            Mail::to($referral->referred_email)->send(new ReferralInvitationMail($mailable, $referrer, $followUp));
            $referral->increment('email_count');
        } catch (\Throwable $e) {
            Log::warning('referral invitation not sent: '.$e->getMessage(), ['referral' => $referral->id]);
        }
    }

    /** After a Pending referral is rejected, invite the next artist queued for the same person. */
    private function inviteNextQueued(Referral $done): void
    {
        $next = Referral::query()->whereKeyNot($done->id)
            ->where('status', ReferralStatus::Pending->value)
            ->whereRaw('LOWER(referred_email) = ?', [strtolower((string) $done->referred_email)])
            ->where('created_at', '>', $done->getRawOriginal('created_at'))
            ->orderBy('created_at')
            ->first();
        if ($next && ! $this->isExpired($next)) {
            $this->sendInvitation($next, true);
        }
    }

    private function assertAnswerable(Referral $referral, bool $allowConfirmed = false): void
    {
        $open = $referral->status === ReferralStatus::Pending->value || ($allowConfirmed && $referral->status === ReferralStatus::Confirmed->value);
        if (! $open || $this->isExpired($referral)) {
            throw CustomersFailure::conflict('This referral is no longer available.');
        }
    }

    /** Refuse people who already have a staff/artist account, and anyone with an open referral. */
    private function assertReferable(ReferralData $data, ?int $ignoreId = null): void
    {
        $digits = Phone::digits($data->phone);
        $existing = User::query()->whereIn('type', ['artist', 'admin', 'sales'])
            ->where(function ($w) use ($data, $digits): void {
                $w->whereRaw('LOWER(email) = ?', [$data->email]);
                if (strlen($digits) === 10) {
                    $w->orWhereRaw("RIGHT(REGEXP_REPLACE(COALESCE(phone, ''), '[^0-9]', ''), 10) = ?", [$digits]);
                }
            })
            ->first(['name', 'type', 'email', 'phone']);
        if ($existing) {
            $emailHit = strcasecmp((string) $existing->email, $data->email) === 0;
            $phoneHit = strlen($digits) === 10 && substr(Phone::digits($existing->phone), -10) === $digits;
            $which = $emailHit && $phoneHit ? 'Both email and phone are already in use.' : ($emailHit ? 'Email is already registered.' : 'Phone is already registered.');
            $role = self::ROLE_LABEL[$existing->type] ?? 'a member';
            throw CustomersFailure::conflict(
                "{$existing->name} is already registered as {$role}. {$which} Please refer another artist.",
                array_filter(['email' => $emailHit ? 'Already a TattooMe account' : null, 'phone' => $phoneHit ? 'Already a TattooMe account' : null]),
            );
        }

        $now = ShopTime::now()->format('Y-m-d H:i:s');
        $open = Referral::query()
            ->whereRaw('LOWER(referred_email) = ?', [$data->email])
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where(fn ($q) => $q->where('status', ReferralStatus::Confirmed->value)
                ->orWhere(fn ($p) => $p->where('status', ReferralStatus::Pending->value)->where(fn ($e) => $e->whereNull('expires_at')->orWhere('expires_at', '>=', $now))))
            ->exists();
        if ($open) {
            throw CustomersFailure::conflict('This artist already has an open referral. If they reject it or it expires, you can refer them.', ['email' => 'Already referred by another artist']);
        }
    }
}
