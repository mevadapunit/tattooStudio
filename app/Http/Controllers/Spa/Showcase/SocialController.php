<?php

namespace App\Http\Controllers\Spa\Showcase;

use App\core\notification\NotificationInterface;
use App\Helper\UserHelper;
use App\Mail\ReferralCreditMail;
use App\Mail\ReferralSignupMail;
use App\Models\ArtistData;
use App\Models\Artwork;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Meta (Facebook Page + Instagram) credentials of the signed-in artist, and the status of their
 * latest artwork posts. Replaces artist DashboardController@social_media_post
 * (artists.social_media_post) and ArtistController@social_media_post (artists.socialMediaPostUpdate),
 * including the referral activation and its emails / notifications.
 *
 * Secrets are write-only here: the App Secret and access token are never sent back; leaving them
 * blank keeps the saved value (the Blade form showed them in clear text).
 */
class SocialController extends ShowcaseController
{
    public function show(): JsonResponse
    {
        $this->ensurePlan();
        return response()->json($this->payload($this->record()));
    }

    public function update(Request $request): JsonResponse
    {
        $this->ensurePlan();
        $data = $this->record();

        $validated = $request->validate([
            'appId' => 'required|string|max:255',
            'appSecret' => [$data->app_secret ? 'nullable' : 'required', 'string', 'max:255'],
            'facebookPageId' => 'required|string|max:255',
            'facebookPageName' => 'required|string|max:255',
            'instagramAccountId' => 'required|string|max:255',
            'instagramUsername' => 'required|string|max:255',
            'accessToken' => [$data->access_token ? 'nullable' : 'required', 'string', 'max:5000'],
        ], [], [
            'appId' => 'Facebook App ID', 'appSecret' => 'Facebook App Secret', 'facebookPageId' => 'Facebook Page ID',
            'facebookPageName' => 'Facebook Page name', 'instagramAccountId' => 'Instagram Business Account ID',
            'instagramUsername' => 'Instagram username', 'accessToken' => 'access token',
        ]);

        $update = [
            'app_id' => trim($validated['appId']),
            'facebook_page_id' => trim($validated['facebookPageId']),
            'facebook_page_name' => trim($validated['facebookPageName']),
            'instagram_account_id' => trim($validated['instagramAccountId']),
            'instagram_username' => trim($validated['instagramUsername']),
        ];
        if (filled($validated['appSecret'] ?? null)) {
            $update['app_secret'] = trim($validated['appSecret']);
        }
        if (filled($validated['accessToken'] ?? null)) {
            $update['access_token'] = trim($validated['accessToken']);
        }

        ArtistData::where('id', $data->id)->update($update);

        $artist = User::find($data->artist_id);
        $referral = $artist ? $this->checkReferredArtistLogin($artist, $update['instagram_username']) : false;

        return response()->json($this->payload($data->fresh()) + [
            'ok' => true,
            'message' => 'Social media credentials updated successfully.',
            'referralActivated' => $referral,
        ]);
    }

    // ------------------------------------------------------------------

    private function record(): ArtistData
    {
        return ArtistData::where('artist_id', $this->user()->id)->first() ?? $this->notFound('Your artist profile');
    }

    private function payload(ArtistData $d): array
    {
        $filled = fn (string $k) => trim((string) ($d->{$k} ?? '')) !== '';
        $token = (string) ($d->access_token ?? '');

        $posts = Artwork::where('user_id', $d->artist_id)
            ->where(fn ($w) => $w->whereIn('facebook_page_status', ['posted', 'failed'])->orWhereIn('instagram_status', ['posted', 'failed']))
            ->latest('id')->limit(8)->get();

        return [
            'appId' => (string) $d->app_id,
            'facebookPageId' => (string) $d->facebook_page_id,
            'facebookPageName' => (string) $d->facebook_page_name,
            'instagramAccountId' => (string) $d->instagram_account_id,
            'instagramUsername' => (string) $d->instagram_username,
            'hasAppSecret' => $filled('app_secret'),
            'hasAccessToken' => $filled('access_token'),
            'accessTokenPreview' => $token !== '' ? '…' . substr($token, -6) : null,
            'tokenExpiresAt' => $this->stamp($d->expires_at),
            // Same checks as /check-meta.
            'hasInstagram' => $filled('instagram_account_id') && $filled('instagram_username') && $filled('access_token'),
            'hasFacebook' => $filled('app_id') && $filled('app_secret') && $filled('facebook_page_id') && $filled('facebook_page_name') && $filled('access_token'),
            'recentPosts' => $posts->map(fn (Artwork $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'imageUrl' => $this->imageUrl('ArtworkImage', $a->image),
                'createdAt' => $this->stamp($a->created_at),
                'facebook' => ['status' => in_array($a->facebook_page_status, ['posted', 'failed'], true) ? $a->facebook_page_status : 'pending', 'error' => $a->facebook_page_status === 'failed' ? $a->facebook_page_error : null],
                'instagram' => ['status' => in_array($a->instagram_status, ['posted', 'failed'], true) ? $a->instagram_status : 'pending', 'error' => $a->instagram_status === 'failed' ? $a->instagram_error : null],
            ])->values(),
        ];
    }

    /** Copy of ArtistController::checkReferredArtistLogin (+ sendReferralEmails). True when a referral was accepted. */
    private function checkReferredArtistLogin(User $artist, string $instaHandle): bool
    {
        $email = $artist->email;

        $existing = Referral::where('referred_email', $email)
            ->where('referred_instagram_id', $instaHandle)
            ->where('status', '!=', 'Pending')
            ->first();
        if ($existing) {
            return false;
        }

        $referral = Referral::where('referred_email', $email)->where('referred_instagram_id', $instaHandle)
            ->where('status', 'Confirmed')->orderBy('id')->first()
            ?? Referral::where('referred_email', $email)->where('referred_instagram_id', $instaHandle)
                ->where('status', 'Pending')->orderBy('id')->first();

        if (!$referral) {
            return false;
        }

        $referral->update(['status' => 'Accept', 'referred_user_id' => $artist->id]);
        $this->sendReferralEmails($referral, $artist);
        return true;
    }

    private function sendReferralEmails(Referral $referral, User $referredArtist): void
    {
        $referringArtist = User::with('artistData')->find($referral->artist_id);
        if (!$referringArtist) {
            return;
        }
        $notifications = app(NotificationInterface::class);

        Mail::to($referredArtist->email)->send(new ReferralCreditMail($referral, $referringArtist, $referredArtist, false));
        $notifications->createNotification([
            'receiver_id' => $referredArtist->id,
            'sender_id' => null,
            'title' => 'Referral Signup Notification',
            'message' => UserHelper::buildReferralCreditNotificationForReferredArtist($referral, $referringArtist, $referredArtist),
            'eRead' => false,
            'created_at' => now(self::TZ),
        ]);

        Mail::to($referringArtist->email)->send(new ReferralSignupMail($referral, $referringArtist, $referredArtist));
        $notifications->createNotification([
            'receiver_id' => $referringArtist->id,
            'sender_id' => null,
            'title' => 'Referral Signup Notification',
            'message' => UserHelper::buildReferralSignupNotification($referral, $referringArtist, $referredArtist),
            'eRead' => false,
            'created_at' => now(self::TZ),
        ]);
    }
}
