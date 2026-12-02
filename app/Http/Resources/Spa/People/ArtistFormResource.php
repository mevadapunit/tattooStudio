<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\People;

use App\Domain\People\Enums\ArtistFileKind;
use App\Domain\People\Services\ArtistFileStore;
use App\Domain\People\Support\ArtistProfileFields;
use App\Domain\People\Support\PlanBadge;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The artist profile form's values (tattoome-next ArtistFormDto): GET /artists/{id}/form and
 * GET /artist-account/profile.
 *
 * @property User $resource
 */
final class ArtistFormResource extends JsonResource
{
    public static $wrap = null;

    private const ADMIN_EMAIL = 'info@tattoome.net';

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $artist = $this->resource;
        $d = $artist->artistData;
        $files = app(ArtistFileStore::class);
        $bySales = (int) $artist->created_by > 0 && $artist->createdBy !== null;

        return [
            'id' => $artist->id,
            'name' => (string) $artist->name,
            'username' => (string) $artist->username,
            'email' => (string) $artist->email,
            'avatarUrl' => $files->ref(ArtistFileKind::Avatar, $artist->profile_image)['url'] ?? null,
            'accountHold' => (int) $artist->account_hold === 1,
            'signUpDate' => optional($d?->created_at ?? $artist->created_at)->format('Y-m-d'),
            'createdBy' => $bySales ? ['id' => $artist->createdBy->id, 'name' => $artist->createdBy->name, 'email' => $artist->createdBy->email, 'role' => 'SALES'] : null,
            'creatorEmail' => $bySales ? (string) $artist->createdBy->email : self::ADMIN_EMAIL,
            'referredByEmail' => $this->referredByEmail($artist),
            'plan' => app(PlanBadge::class)->forArtist((int) $artist->id),
            'studioAdminActive' => ! empty($d?->shop_password),
            'profile' => $this->profile($artist),
            'files' => collect(ArtistFileKind::cases())->mapWithKeys(fn (ArtistFileKind $k): array => [$k->value => $files->ref($k, $files->current($artist, $k))])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function profile(User $artist): array
    {
        $d = $artist->artistData;
        $t = $artist->timeData;
        $str = static fn (mixed $v): string => $v === null ? '' : (string) $v;
        $num = static fn (mixed $v): float|int|string => $v === null || $v === '' ? '' : (is_numeric($v) ? $v + 0 : (string) $v);

        $hours = [];
        foreach (ArtistProfileFields::DAYS as $day => $prefix) {
            $from = substr($str($t?->{"{$prefix}_from"}), 0, 5);
            $to = substr($str($t?->{"{$prefix}_to"}), 0, 5);
            $closed = $t === null ? $day === 'sunday' : ($from === ArtistProfileFields::CLOSED && $to === ArtistProfileFields::CLOSED) || $from === '' || $to === '';
            $hours[$day] = ['closed' => $closed, 'from' => $closed || $from === '' ? '09:00' : $from, 'to' => $closed || $to === '' ? '17:00' : $to];
        }
        $amenities = [];
        foreach (ArtistProfileFields::AMENITIES as $key => $column) {
            $amenities[$key] = strtolower($str($d?->{$column})) === 'yes';
        }
        $introType = match ($d?->introduction_video_type) {
            'upload' => 'UPLOAD',
            'link' => 'LINK',
            default => null,
        };
        $license = $d?->license_expiration ? substr((string) $d->license_expiration, 0, 7) : '';

        return [
            'phone' => $str($artist->phone),
            'yearsInTrade' => $num($d?->years_in_trade),
            'address' => $str($artist->address),
            'address2' => $str($artist->address2),
            'country' => $str($artist->country) ?: 'USA',
            'state' => $str($artist->state),
            'city' => $str($artist->city),
            'zipcode' => $str($artist->zipcode),
            'latitude' => is_numeric($artist->latitude) ? (float) $artist->latitude : null,
            'longitude' => is_numeric($artist->longitude) ? (float) $artist->longitude : null,
            'hourlyRate' => $num($d?->hourly_rate),
            'shopPercentage' => $num($d?->shop_percentage),
            'ccFees' => $d?->cc_fees ? (string) $d->cc_fees : '',
            'ccFeesPercentage' => $num($d?->cc_fees_percentage),
            'shopName' => $str($d?->shop_name),
            'shopEmail' => $str($d?->shop_email),
            'shopWebsite' => $str($d?->shop_website),
            'depositAmount' => $num($d?->deposit_amount),
            'zelleEmail' => $str($d?->zelle_email),
            'zellePhone' => $str($d?->zelle_phone),
            'paypalName' => $str($d?->paypal_name),
            'paymentMethods' => array_values(array_intersect(ArtistProfileFields::csv($d?->payment_method), ArtistProfileFields::PAYMENT_METHODS)),
            'specialties' => array_values(array_unique(array_map('intval', array_filter([$d?->specialty, $d?->specialty2, $d?->specialty3, $d?->specialty4, $d?->specialty5])))),
            'amenities' => $amenities,
            'languages' => array_values(array_intersect(ArtistProfileFields::csv($d?->language_spoken), ArtistProfileFields::LANGUAGES)),
            'wontDo' => array_values(array_intersect(ArtistProfileFields::csv($d?->wont_do), ArtistProfileFields::WONT_DO)),
            'uniqueOfferings' => array_values(array_intersect(ArtistProfileFields::csv($d?->unique_offerings), ArtistProfileFields::UNIQUE_OFFERINGS)),
            'instaHandle' => $str($d?->insta_handle),
            'facebookHandle' => $str($d?->facebook_handle),
            'youtubeHandle' => $str($d?->youtube_handle),
            'twitterHandle' => $str($d?->twitter_handle),
            'googleMapUrl' => $str($d?->google_map_api),
            'yelpUrl' => $str($d?->yelp_api),
            'introVideoType' => $introType,
            'introVideoLink' => $introType === 'LINK' ? $str($d?->introduction_video) : '',
            'matterportVirtualTour' => $str($d?->matterport_virtual_tour),
            'bbpExpiration' => $d?->bbp_expiration ? substr((string) $d->bbp_expiration, 0, 10) : '',
            'licenseExpiration' => $license,
            'hours' => $hours,
        ];
    }

    /** Same precedence as the Blade edit page: accepted referral, saved email, sales rep, admin. */
    private function referredByEmail(User $artist): string
    {
        $referral = Referral::query()->where('referred_user_id', $artist->id)->where('status', 'Accept')->first();
        if ($referral !== null && ($email = User::query()->whereKey($referral->artist_id)->value('email'))) {
            return (string) $email;
        }
        $saved = (string) $artist->artistData?->referred_by_email;
        if ($saved !== '' && $saved !== $artist->email) {
            return $saved;
        }
        if ((int) $artist->created_by > 0 && $artist->createdBy !== null) {
            return (string) $artist->createdBy->email;
        }

        return self::ADMIN_EMAIL;
    }
}
