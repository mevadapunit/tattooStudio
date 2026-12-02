<?php

declare(strict_types=1);

namespace App\Domain\People\Actions;

use App\core\notification\NotificationInterface;
use App\Domain\People\Queries\ReferralForEmail;
use App\Helper\UserHelper;
use App\Mail\ReferralCreditMail;
use App\Mail\ReferralSignupMail;
use App\Models\ArtistData;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * A new artist who was referred: mark the referral accepted, remember who referred them and tell both
 * artists (same emails and bell notifications as the Blade create).
 */
final class LinkReferralForNewArtist
{
    public function __construct(
        private readonly ReferralForEmail $referrals,
        private readonly NotificationInterface $notifications,
    ) {}

    public function handle(User $artist): ?Referral
    {
        $referral = $this->referrals->find((string) $artist->email);
        if ($referral === null) {
            return null;
        }
        $referral->update(['status' => 'Accept', 'referred_user_id' => $artist->id]);
        $referrer = User::query()->with('artistData')->find($referral->artist_id);
        if ($referrer === null) {
            return $referral;
        }
        ArtistData::query()->where('artist_id', $artist->id)->update(['referred_by_email' => $referrer->email]);

        try {
            Mail::to($artist->email)->send(new ReferralCreditMail($referral, $referrer, $artist, false));
            $this->notify($artist->id, UserHelper::buildReferralCreditNotificationForReferredArtist($referral, $referrer, $artist));
            Mail::to($referrer->email)->send(new ReferralSignupMail($referral, $referrer, $artist));
            $this->notify($referrer->id, UserHelper::buildReferralSignupNotification($referral, $referrer, $artist));
        } catch (Throwable $e) {
            Log::error('Referral emails failed: '.$e->getMessage());
        }

        return $referral;
    }

    private function notify(int $receiverId, string $message): void
    {
        $this->notifications->createNotification([
            'receiver_id' => $receiverId,
            'sender_id' => null,
            'title' => 'Referral Signup Notification',
            'message' => $message,
            'eRead' => false,
            'created_at' => now('America/Los_Angeles'),
        ]);
    }
}
