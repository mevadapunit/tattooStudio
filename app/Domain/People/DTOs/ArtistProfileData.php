<?php

declare(strict_types=1);

namespace App\Domain\People\DTOs;

use App\Domain\People\Support\ArtistProfileFields;
use Carbon\CarbonImmutable;

/**
 * Validated artist profile form (tattoome-next artistProfileSchema), shared by Admin/Sales create
 * and edit and the artist's own Shop profile. Maps to the legacy users / artist_data / time_tables columns.
 */
final readonly class ArtistProfileData
{
    /**
     * @param  list<int>  $specialties
     * @param  array<string, bool>  $amenities
     * @param  list<string>  $languages
     * @param  list<string>  $paymentMethods
     * @param  list<string>  $wontDo
     * @param  list<string>  $uniqueOfferings
     * @param  array<string, array{closed: bool, from: string, to: string}>  $hours
     */
    public function __construct(
        public string $phone,
        public int $yearsInTrade,
        public string $address,
        public ?string $address2,
        public string $country,
        public string $state,
        public string $city,
        public string $zipcode,
        public ?float $latitude,
        public ?float $longitude,
        public float $hourlyRate,
        public float $shopPercentage,
        public string $ccFees,
        public float $ccFeesPercentage,
        public string $shopName,
        public string $shopEmail,
        public ?string $shopWebsite,
        public float $depositAmount,
        public ?string $zelleEmail,
        public ?string $zellePhone,
        public ?string $paypalName,
        public array $paymentMethods,
        public array $specialties,
        public array $amenities,
        public array $languages,
        public array $wontDo,
        public array $uniqueOfferings,
        public ?string $instaHandle,
        public ?string $facebookHandle,
        public ?string $youtubeHandle,
        public ?string $twitterHandle,
        public ?string $googleMapUrl,
        public ?string $yelpUrl,
        public ?string $introVideoType,
        public ?string $introVideoLink,
        public ?string $matterportVirtualTour,
        public ?string $bbpExpiration,
        public ?string $licenseExpiration,
        public array $hours,
    ) {}

    /** @param  array<string, mixed>  $v  FormRequest::validated() */
    public static function fromValidated(array $v): self
    {
        $text = static fn (string $k): ?string => isset($v[$k]) && trim((string) $v[$k]) !== '' ? trim((string) $v[$k]) : null;
        $num = static fn (string $k): ?float => isset($v[$k]) && $v[$k] !== '' ? (float) $v[$k] : null;

        $amenities = [];
        foreach (array_keys(ArtistProfileFields::AMENITIES) as $key) {
            $amenities[$key] = (bool) ($v['amenities'][$key] ?? false);
        }
        $hours = [];
        foreach (array_keys(ArtistProfileFields::DAYS) as $day) {
            $h = $v['hours'][$day];
            $hours[$day] = ['closed' => (bool) $h['closed'], 'from' => (string) $h['from'], 'to' => (string) $h['to']];
        }

        return new self(
            phone: (string) $v['phone'],
            yearsInTrade: (int) $v['yearsInTrade'],
            address: trim((string) $v['address']),
            address2: $text('address2'),
            country: trim((string) $v['country']),
            state: trim((string) $v['state']),
            city: trim((string) $v['city']),
            zipcode: trim((string) $v['zipcode']),
            latitude: $num('latitude'),
            longitude: $num('longitude'),
            hourlyRate: (float) $v['hourlyRate'],
            shopPercentage: (float) $v['shopPercentage'],
            ccFees: (string) $v['ccFees'],
            ccFeesPercentage: (float) $v['ccFeesPercentage'],
            shopName: trim((string) $v['shopName']),
            shopEmail: strtolower(trim((string) $v['shopEmail'])),
            shopWebsite: $text('shopWebsite'),
            depositAmount: (float) $v['depositAmount'],
            zelleEmail: ($z = $text('zelleEmail')) !== null ? strtolower($z) : null,
            zellePhone: $text('zellePhone'),
            paypalName: $text('paypalName'),
            paymentMethods: array_values(array_unique($v['paymentMethods'])),
            specialties: array_values(array_map('intval', $v['specialties'])),
            amenities: $amenities,
            languages: array_values(array_unique($v['languages'])),
            wontDo: array_values(array_unique($v['wontDo'] ?? [])),
            uniqueOfferings: array_values(array_unique($v['uniqueOfferings'] ?? [])),
            instaHandle: $text('instaHandle'),
            facebookHandle: $text('facebookHandle'),
            youtubeHandle: $text('youtubeHandle'),
            twitterHandle: $text('twitterHandle'),
            googleMapUrl: $text('googleMapUrl'),
            yelpUrl: $text('yelpUrl'),
            introVideoType: $text('introVideoType'),
            introVideoLink: $text('introVideoLink'),
            matterportVirtualTour: $text('matterportVirtualTour'),
            bbpExpiration: $text('bbpExpiration'),
            licenseExpiration: $text('licenseExpiration'),
            hours: $hours,
        );
    }

    /** @return array<string, mixed> */
    public function userColumns(): array
    {
        return [
            'phone' => $this->phone,
            'address' => $this->address,
            'address2' => $this->address2,
            'country' => $this->country,
            'state' => $this->state,
            'city' => $this->city,
            'zipcode' => $this->zipcode,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }

    /** artist_data columns, without files, intro video and the Studio Admin password. @return array<string, mixed> */
    public function artistDataColumns(): array
    {
        $cols = [
            'years_in_trade' => $this->yearsInTrade,
            'hourly_rate' => $this->hourlyRate,
            'shop_percentage' => $this->shopPercentage,
            'cc_fees' => $this->ccFees,
            'cc_fees_percentage' => $this->ccFeesPercentage,
            'shop_name' => $this->shopName,
            'shop_email' => $this->shopEmail,
            'shop_website' => $this->shopWebsite,
            'deposit_amount' => $this->depositAmount,
            'zelle_email' => $this->zelleEmail,
            'zelle_phone' => $this->zellePhone,
            'paypal_name' => $this->paypalName,
            'payment_method' => implode(',', $this->paymentMethods),
            'specialty' => $this->specialties[0] ?? null,
            'specialty2' => $this->specialties[1] ?? null,
            'specialty3' => $this->specialties[2] ?? null,
            'specialty4' => $this->specialties[3] ?? null,
            'specialty5' => $this->specialties[4] ?? null,
            'language_spoken' => implode(',', $this->languages),
            'wont_do' => $this->wontDo ? implode(',', $this->wontDo) : null,
            'unique_offerings' => $this->uniqueOfferings ? implode(',', $this->uniqueOfferings) : null,
            'insta_handle' => $this->instaHandle,
            'facebook_handle' => $this->facebookHandle,
            'youtube_handle' => $this->youtubeHandle,
            'twitter_handle' => $this->twitterHandle,
            'google_map_api' => $this->googleMapUrl,
            'yelp_api' => $this->yelpUrl,
            'matterport_virtual_tour' => $this->matterportVirtualTour,
            'bbp_expiration' => $this->bbpExpiration,
            // "yyyy-MM" → last day of that month, as the Blade form stored it.
            'license_expiration' => $this->licenseExpiration
                ? CarbonImmutable::createFromFormat('Y-m-d', $this->licenseExpiration.'-01')->endOfMonth()->format('Y-m-d')
                : null,
        ];
        foreach (ArtistProfileFields::AMENITIES as $key => $column) {
            $cols[$column] = $this->amenities[$key] ? 'yes' : 'no';
        }

        return $cols;
    }

    /** @return array<string, string> time_tables columns (closed day = 00:00 – 00:00) */
    public function timetableColumns(): array
    {
        $cols = [];
        foreach (ArtistProfileFields::DAYS as $day => $prefix) {
            $h = $this->hours[$day];
            $cols["{$prefix}_from"] = $h['closed'] ? ArtistProfileFields::CLOSED : $h['from'];
            $cols["{$prefix}_to"] = $h['closed'] ? ArtistProfileFields::CLOSED : $h['to'];
        }

        return $cols;
    }
}
