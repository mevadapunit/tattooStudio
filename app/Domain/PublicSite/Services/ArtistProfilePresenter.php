<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Services;

use App\core\travel\TravelInterface;
use App\Domain\PublicSite\Support\PublicFiles;
use App\Models\Artwork;
use App\Models\Carousel;
use App\Models\Style;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The public artist profile (/a/{slug}) in tattoome-next's shape (modules/public/site-artists.ts + customer
 * artistProfile): whitelisted fields only, contact details and badges hidden on trial / limited tiers, intro
 * video for Tier 2+ (the Blade rules). Studio 360° scenes have no Laravel table, so `tour360` is always empty.
 */
final class ArtistProfilePresenter
{
    private const TZ = 'America/Los_Angeles';

    /** tattoome-next AMENITIES order → artist_data column. */
    private const AMENITIES = [
        'walk_in_welcome' => 'Walk-ins welcome',
        'consultation_available' => 'Free consultation',
        'certified_professionals' => 'Certified professionals',
        'parking' => 'Parking',
        'bike_parking' => 'Bike parking',
        'wheel_chair_accessible' => 'Wheelchair accessible',
        'air_conditioned' => 'Air conditioned',
        'wifi_available' => 'Free Wi-Fi',
        'water_available' => 'Water',
        'coffee_available' => 'Coffee',
        'mask_worn' => 'Masks worn',
        'vaccinated_staff' => 'Vaccinated staff',
    ];

    /** Day → timetable column prefix (Laravel's spelling). */
    private const DAYS = ['monday' => 'monday', 'tuesday' => 'tuesday', 'wednesday' => 'wednesday', 'thursday' => 'thrusday', 'friday' => 'friday', 'saturday' => 'saterday', 'sunday' => 'sunday'];

    public function __construct(private readonly TravelInterface $travel, private readonly PublicFiles $files) {}

    /** @return array<string, mixed> */
    public function present(User $a): array
    {
        $d = $a->artistData;
        $today = CarbonImmutable::now(self::TZ)->toDateString();
        $sub = Subscription::query()->where('user_id', $a->id)->where('is_plan_active', 1)->orderByDesc('id')->first();
        $hide = $sub !== null && in_array($sub->tier_state, ['tier_t', 'tier_l'], true);
        $tier2 = $this->tier2OrHigher($sub);
        $licensed = ! $hide && $d && ! empty($d->license_expiration) && (string) $d->license_expiration >= $today;
        $bbp = ! $hide && $d && ! empty($d->bbp_expiration) && (string) $d->bbp_expiration >= $today;
        $address = ($d->shop_address ?? null) ?: (implode(', ', array_filter([$a->address, $a->city, $a->state, $a->zipcode])) ?: null);
        $live = fn ($q) => $q->where(fn ($w) => $w->whereNull('from_date')->orWhere('from_date', '<=', $today))->where(fn ($w) => $w->whereNull('to_date')->orWhere('to_date', '>=', $today));
        $banner = $live($a->bannerImages()->whereNotNull('banner_image'))->orderByDesc('id')->value('banner_image');
        $carousels = $live(Carousel::query()->where('user_id', $a->id)->whereNotNull('carousel'))->orderByDesc('id')->limit(20)->get();
        $artworks = Artwork::query()->public()->where('user_id', $a->id);
        $mapUrl = ($d->google_map_api ?? null) ?: ($address ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address) : null);

        return [
            'ref' => (string) $a->id,
            'name' => $a->name,
            'username' => $a->username,
            'avatarUrl' => $this->files->existing('ProfileImage', $a->profile_image),
            'bannerUrl' => $this->files->url('BannerImage', $banner),
            'coverUrl' => null,
            'collage' => (clone $artworks)->whereNotNull('image')->latest()->limit(3)->pluck('image')->map(fn ($i) => $this->files->url('ArtworkImage', $i))->filter()->values(),
            'shopName' => ($d->shop_name ?? null) ?: null,
            'shopLogoUrl' => $this->files->url('ShopLogo', $d->shop_logo ?? null),
            'address' => $address,
            'city' => $a->city,
            'state' => $a->state,
            'mapUrl' => $mapUrl,
            'contact' => $hide ? null : [
                'phone' => $a->phone,
                'email' => ($d->shop_email ?? null) ?: $a->email,
                'website' => $this->noSpaces($d->shop_website ?? null),
                'instagram' => $this->noSpaces($d->insta_handle ?? null),
                'facebook' => $this->noSpaces($d->facebook_handle ?? null),
                'youtube' => $this->noSpaces($d->youtube_handle ?? null),
                'twitter' => $this->noSpaces($d->twitter_handle ?? null),
                'yelp' => $this->noSpaces($d->yelp_api ?? null),
                'googleMap' => $this->noSpaces($d->google_map_api ?? null),
            ],
            'hourlyRate' => isset($d->hourly_rate) && $d->hourly_rate !== '' ? (float) $d->hourly_rate : null,
            'yearsInTrade' => isset($d->years_in_trade) && $d->years_in_trade !== '' ? (int) $d->years_in_trade : null,
            'certified' => ($d->certified_professionals ?? 'no') === 'yes',
            'badgesHidden' => $hide,
            'licensed' => $licensed,
            'bbpCompliant' => $bbp,
            'topRated' => ! $hide && $tier2,
            'verified' => ! $hide && (bool) $a->artist_verified && ($licensed || $bbp),
            // Laravel has no consent-form log to count; the Blade page showed this badge to every visible artist.
            'consentCompliant' => ! $hide,
            'latestWork' => $carousels->map(fn ($c) => ['id' => (string) $c->id, 'url' => $this->files->url('Carousel', $c->carousel), 'description' => $c->description])->values(),
            'virtualTour' => $this->virtualTour($d->matterport_virtual_tour ?? null),
            'tour360' => [],
            'introVideo' => $tier2 && ! $hide ? $this->introVideo($d) : null,
            'depositAmount' => (float) ($d->deposit_amount ?? 0),
            'styles' => $this->styles($d),
            'languages' => ($d->language_spoken ?? null) ?: null,
            'uniqueOfferings' => ($d->unique_offerings ?? null) ?: null,
            'wontDo' => ($d->wont_do ?? null) ?: null,
            'paymentMethods' => array_values(array_unique(array_map(fn ($m) => $m === 'Venomo' ? 'Venmo' : $m, $this->list($d->payment_method ?? null)))),
            'amenities' => array_values(array_filter(self::AMENITIES, fn ($label, $col) => ($d->$col ?? 'no') === 'yes', ARRAY_FILTER_USE_BOTH)),
            'hours' => $this->hours($a),
            'travel' => $this->travel->getActiveTravelDestinations($a->id)->map(fn ($t) => [
                'id' => (string) $t->id,
                'destinationName' => $t->destination_name,
                'isConvention' => (bool) preg_match('/convention/i', (string) $t->destination_name),
                'address' => implode(', ', array_filter([$t->address, $t->address_line_2])),
                'city' => $t->city,
                'state' => $t->state,
                'country' => $t->country,
                'zipCode' => $t->zip_code,
                'startDate' => $t->start_date ? substr((string) $t->start_date, 0, 10) : null,
                'endDate' => $t->end_date ? substr((string) $t->end_date, 0, 10) : null,
                'mapUrl' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(implode(' ', [$t->address, $t->city, $t->state, $t->zip_code])),
            ])->values(),
            'artworkCount' => (clone $artworks)->count(),
        ];
    }

    /** Public gallery page: newest first. @return array{data: mixed, meta: array<string, int>} */
    public function artworks(User $a, int $page, int $pageSize): array
    {
        /** @var LengthAwarePaginator $p */
        $p = Artwork::query()->public()->where('user_id', $a->id)->with(['style:id,title', 'subject:id,title', 'placement:id,title'])->latest()->paginate($pageSize, ['*'], 'page', $page);

        return [
            'data' => collect($p->items())->map(fn (Artwork $w) => [
                'id' => (string) $w->id,
                'title' => $w->title ?: 'Tattoo',
                'imageUrl' => $this->files->url('ArtworkImage', $w->image),
                'style' => $w->style?->title,
                'subject' => $w->subject?->title,
                'placement' => $w->placement?->title,
            ])->values(),
            'meta' => ['page' => $p->currentPage(), 'pageSize' => $p->perPage(), 'total' => $p->total(), 'pageCount' => max(1, $p->lastPage())],
        ];
    }

    /** @return list<array{day: string, from: ?string, to: ?string, closed: bool}> */
    private function hours(User $a): array
    {
        $t = $a->timeData;
        $out = [];
        foreach (self::DAYS as $day => $col) {
            $from = $t?->{"{$col}_from"} ?: null;
            $to = $t?->{"{$col}_to"} ?: null;
            $closed = ! $t || ! $from || ! $to || ($from === '00:00' && $to === '00:00') || $to <= $from;
            $out[] = ['day' => $day, 'from' => $closed ? null : substr((string) $from, 0, 5), 'to' => $closed ? null : substr((string) $to, 0, 5), 'closed' => $closed];
        }

        return $out;
    }

    /** @return list<string> */
    private function styles(mixed $d): array
    {
        if (! $d) {
            return [];
        }
        $ids = array_filter([$d->specialty, $d->specialty2, $d->specialty3, $d->specialty4, $d->specialty5]);
        $titles = Style::query()->whereIn('id', $ids)->pluck('title', 'id');

        return array_values(array_filter(array_map(fn ($id) => isset($titles[$id]) ? trim((string) $titles[$id]) : null, $ids)));
    }

    /** Legacy hasTier2OrHigher: an active trial, or a paid plan at the Tier 2 price or above. */
    private function tier2OrHigher(?Subscription $sub): bool
    {
        if (! $sub) {
            return false;
        }
        if ($sub->plan_name === 'Limited' && $sub->status === 'Active') {
            return true;
        }
        $tier2Price = (float) (SubscriptionPlan::query()->where('id', 2)->value('price') ?? 50);

        return (float) $sub->subscription_plan >= $tier2Price && in_array($sub->status, ['Paid', 'Processing Payment'], true);
    }

    /** @return array{url: string, embed: bool}|null */
    private function virtualTour(?string $value): ?array
    {
        $src = $this->embedSrc($value);

        return $src ? ['url' => $src, 'embed' => (bool) preg_match('#matterport\.com|kuula\.co|momento360|cloudpano#i', $src)] : null;
    }

    /** @return array{kind: string, url: string}|null */
    private function introVideo(mixed $d): ?array
    {
        if (! $d || empty($d->introduction_video)) {
            return null;
        }
        if ($d->introduction_video_type === 'upload') {
            return ['kind' => 'file', 'url' => (string) $this->files->url('IntroductionVideos', $d->introduction_video)];
        }
        $src = $this->embedSrc($d->introduction_video);

        return $src ? ['kind' => 'embed', 'url' => $src] : null;
    }

    /** src="…" out of an <iframe> snippet, or the URL itself; http(s) only. */
    private function embedSrc(?string $value): ?string
    {
        $v = trim((string) $value);
        if (str_contains($v, '<iframe')) {
            $v = preg_match('/src="([^" ]+)"/', $v, $m) ? $m[1] : '';
        }

        return preg_match('#^https?://#i', $v) ? $v : null;
    }

    private function noSpaces(?string $v): ?string
    {
        $v = preg_replace('/\s+/', '', (string) $v);

        return $v === '' ? null : $v;
    }

    /** @return list<string> */
    private function list(?string $v): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $v)), 'strlen'));
    }
}
