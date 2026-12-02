<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\People\Artists;

use App\Domain\People\Support\Phone;
use App\Domain\People\Support\StoredFile;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Admin › Artist detail. The profile columns come from users / artist_data / time_tables; the rest
 * (subscriptions, agreement, stats, activity) from App\Domain\People\Queries\ArtistDetailQuery.
 *
 * @mixin User
 */
final class ArtistDetailResource extends JsonResource
{
    /** DB column prefix per weekday (time_tables keeps the legacy spellings). */
    private const DAYS = [
        'sunday' => 'sunday', 'monday' => 'monday', 'tuesday' => 'tuesday', 'wednesday' => 'wednesday',
        'thursday' => 'thrusday', 'friday' => 'friday', 'saturday' => 'saterday',
    ];

    private const AMENITIES = [
        'walk_in_welcome', 'certified_professionals', 'consultation_available', 'parking', 'air_conditioned',
        'water_available', 'coffee_available', 'mask_worn', 'vaccinated_staff', 'wheel_chair_accessible',
        'bike_parking', 'wifi_available', 'artist_of_the_year',
    ];

    /** @param array<string, mixed> $extras */
    public function __construct(User $artist, private readonly array $extras)
    {
        parent::__construct($artist);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var User $a */
        $a = $this->resource;
        $d = $a->artistData;
        $introType = $d?->introduction_video_type;
        $creator = (int) $a->created_by !== 0 ? $a->createdBy : null;

        return [
            'id' => $a->id,
            'name' => $a->name,
            'username' => $a->username,
            'email' => $a->email,
            'phone' => $a->phone,
            'phoneFormatted' => Phone::format($a->phone),
            'avatarUrl' => StoredFile::url('ProfileImage', $a->profile_image),
            'isActive' => (string) $a->status !== '0',
            'accountHold' => (int) $a->account_hold === 1,
            'artistVerified' => $a->artist_verified === 'Verified',
            'createdAt' => $a->created_at?->format('Y-m-d\TH:i:s'),
            'signUpDate' => $a->created_at?->format('Y-m-d'),
            'createdBy' => $creator ? ['id' => $creator->id, 'name' => $creator->name, 'email' => $creator->email, 'role' => strtoupper((string) $creator->type)] : null,
            'referredByEmail' => $this->referredByEmail($a),
            'studioAdminActive' => filled($d?->shop_password),
            'publicProfileUrl' => $a->username ? url('/artist-details/'.rawurlencode($a->username)) : null,
            'profile' => [
                'address' => $a->address,
                'address2' => $a->address2,
                'country' => $a->country,
                'state' => $a->state,
                'city' => $a->city,
                'zipcode' => $a->zipcode,
                'yearsInTrade' => $d?->years_in_trade,
                'hourlyRate' => $d?->hourly_rate,
                'depositAmount' => $d?->deposit_amount,
                'shopPercentage' => $d?->shop_percentage,
                'ccFees' => $d?->cc_fees !== null ? (string) $d->cc_fees : null,
                'ccFeesPercentage' => $d?->cc_fees_percentage,
                'shopName' => $d?->shop_name,
                'shopEmail' => $d?->shop_email,
                'shopWebsite' => $d?->shop_website,
                'zelleEmail' => $d?->zelle_email,
                'zellePhone' => $d?->zelle_phone,
                'paypalName' => $d?->paypal_name,
                'amenities' => collect(self::AMENITIES)->mapWithKeys(fn (string $k): array => [$k => in_array(strtolower((string) $d?->{$k}), ['yes', '1', 'true'], true)])->all(),
                'languages' => $this->csv($d?->language_spoken),
                'paymentMethods' => $this->csv($d?->payment_method),
                'wontDo' => $this->csv($d?->wont_do),
                'uniqueOfferings' => $this->csv($d?->unique_offerings),
                'instaHandle' => $d?->insta_handle,
                'facebookHandle' => $d?->facebook_handle,
                'youtubeHandle' => $d?->youtube_handle,
                'twitterHandle' => $d?->twitter_handle,
                'googleMapUrl' => $d?->google_map_api,
                'yelpUrl' => $d?->yelp_api,
                'matterportVirtualTour' => $d?->matterport_virtual_tour,
                'introVideoType' => $introType ? strtoupper((string) $introType) : null,
                'introVideoLink' => $introType === 'link' ? $d?->introduction_video : null,
            ],
            'hours' => $this->hours($a),
            'licenses' => [
                'bbpExpiration' => $d?->bbp_expiration ? substr((string) $d->bbp_expiration, 0, 10) : null,
                'licenseExpiration' => $d?->license_expiration ? substr((string) $d->license_expiration, 0, 10) : null,
            ],
            'files' => [
                'license' => StoredFile::ref('BannerImage', $a->banner_image),
                'bbp' => StoredFile::ref('blood_borne', $d?->blood_borne),
                'zelleQr' => StoredFile::ref('zelle_qr', $d?->zelle_qr_code),
                'introVideo' => $introType === 'upload' ? StoredFile::ref('IntroductionVideos', $d?->introduction_video) : null,
            ],
        ] + $this->extras;
    }

    /** @return array<string, array{from: string, to: string, closed: bool}> */
    private function hours(User $a): array
    {
        $t = $a->timeData;
        $out = [];
        foreach (self::DAYS as $key => $col) {
            $from = substr((string) ($t?->{$col.'_from'} ?? ''), 0, 5);
            $to = substr((string) ($t?->{$col.'_to'} ?? ''), 0, 5);
            $out[$key] = ['from' => $from ?: '09:00', 'to' => $to ?: '17:00', 'closed' => $from === '00:00' && $to === '00:00'];
        }

        return $out;
    }

    /** @return list<string> */
    private function csv(?string $value): array
    {
        return $value ? array_values(array_filter(array_map('trim', explode(',', $value)), fn (string $v): bool => $v !== '')) : [];
    }

    /** Same precedence as the legacy edit page. */
    private function referredByEmail(User $a): string
    {
        $referral = Referral::query()->where('referred_user_id', $a->id)->where('status', 'Accept')->first();
        if ($referral) {
            return (string) (User::query()->find($referral->artist_id)?->email ?? 'info@tattoome.net');
        }
        $d = $a->artistData;
        if (! empty($d?->referred_by_email) && $d->referred_by_email !== $a->email) {
            return (string) $d->referred_by_email;
        }
        if ((int) $a->created_by !== 0) {
            return (string) (User::query()->find($a->created_by)?->email ?? 'info@tattoome.net');
        }

        return 'info@tattoome.net';
    }
}
