<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\core\artist\ArtistInterface;
use App\Domain\Auth\Services\PasswordInvites;
use App\Domain\Auth\Services\SessionRegistry;
use App\Domain\People\DTOs\MetaCredentials;
use App\Domain\People\Enums\ActivityAction;
use App\Domain\People\Exceptions\PeopleFailure;
use App\Models\ArtistData;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Staff actions on an artist account: hold, password, set-password link, Meta credentials, delete. */
final class ArtistAccounts
{
    public function __construct(
        private readonly ActivityLog $activity,
        private readonly SessionRegistry $sessions,
        private readonly PasswordInvites $invites,
        private readonly ArtistInterface $artists,
    ) {}

    /** Hold or release. A held artist is locked out of the artist panel and Studio Admin. */
    public function toggleHold(User $artist): bool
    {
        $hold = (int) $artist->account_hold !== 1;
        $artist->forceFill(['account_hold' => $hold ? 1 : 0])->save();
        if ($hold) {
            $this->sessions->revokeAll((int) $artist->id);
        }
        $this->activity->record($hold ? ActivityAction::ArtistHold : ActivityAction::ArtistRelease, ActivityLog::ARTIST, (int) $artist->id);

        return $hold;
    }

    public function changePassword(User $artist, string $password): void
    {
        $artist->forceFill(['password' => Hash::make($password), 'failed_login_count' => 0, 'locked_until' => null])->save();
        $this->sessions->revokeAll((int) $artist->id);
        $this->activity->record(ActivityAction::ArtistPasswordReset, ActivityLog::ARTIST, (int) $artist->id);
    }

    public function sendInvite(User $artist): void
    {
        $this->invites->send($artist, 'artist', true);
        $this->activity->record(ActivityAction::ArtistInvite, ActivityLog::ARTIST, (int) $artist->id);
    }

    /**
     * Deletes the account the way the legacy admin did (artworks, banners and subscription records
     * go with it). Their sessions end first.
     */
    public function delete(User $artist): void
    {
        $id = (int) $artist->id;
        $email = $artist->email;
        $this->sessions->revokeAll($id);
        if ($this->artists->deleteArtist($id) !== true) {
            throw PeopleFailure::of(500, 'DELETE_FAILED', 'The artist could not be deleted. Please try again.');
        }
        $this->activity->record(ActivityAction::ArtistDelete, ActivityLog::ARTIST, $id, ['email' => $email]);
    }

    /** @return array<string, mixed> Masked: secrets are never sent back. */
    public function meta(User $artist): array
    {
        $d = ArtistData::query()->where('artist_id', $artist->id)->first();

        return [
            'appId' => (string) ($d?->app_id ?? ''),
            'facebookPageId' => (string) ($d?->facebook_page_id ?? ''),
            'facebookPageName' => (string) ($d?->facebook_page_name ?? ''),
            'instagramAccountId' => (string) ($d?->instagram_account_id ?? ''),
            'instagramUsername' => (string) ($d?->instagram_username ?? ''),
            'hasAppSecret' => filled($d?->app_secret),
            'hasAccessToken' => filled($d?->access_token),
            'tokenExpiresAt' => $d?->expires_at ? (string) $d->expires_at : null,
        ];
    }

    /** The access token is stored encrypted and the app secret as-is, like App\Services\ArtistTokenService reads them. */
    public function updateMeta(User $artist, MetaCredentials $c): void
    {
        $d = ArtistData::query()->firstOrNew(['artist_id' => $artist->id]);
        $missing = [];
        if (! $c->appSecret && blank($d->app_secret)) {
            $missing['appSecret'] = 'Enter the Facebook App Secret.';
        }
        if (! $c->accessToken && blank($d->access_token)) {
            $missing['accessToken'] = 'Enter the access token.';
        }
        if ($missing) {
            throw ValidationException::withMessages($missing);
        }
        $d->forceFill([
            'app_id' => $c->appId,
            'facebook_page_id' => $c->facebookPageId,
            'facebook_page_name' => $c->facebookPageName,
            'instagram_account_id' => $c->instagramAccountId,
            'instagram_username' => $c->instagramUsername,
        ]);
        if ($c->appSecret) {
            $d->app_secret = $c->appSecret;
        }
        if ($c->accessToken) {
            $d->access_token = Crypt::encryptString($c->accessToken);
            $d->expires_at = null;
        }
        $d->save();
        $this->activity->record(ActivityAction::ArtistMetaUpdate, ActivityLog::ARTIST, (int) $artist->id);
    }
}
