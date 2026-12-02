<?php

declare(strict_types=1);

namespace App\Domain\Customer\Services;

use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Domain\Customer\Queries\VisibleArtists;
use App\Domain\Customer\Support\MediaUrls;
use App\Domain\Customer\Support\ShopTime;
use App\Models\Artwork;
use App\Models\BannerImage;
use App\Models\Carousel;
use App\Models\Style;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\TravelDestination;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Find an artist inside the customer panel (reference `customer/artists`): artist search, tattoo image
 * search, one artist's full profile and public gallery. ZIP searches use the miles radius (legacy).
 */
final class ArtistDirectory
{
    private const SPECIALTIES = ['specialty', 'specialty2', 'specialty3', 'specialty4', 'specialty5'];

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

    public function __construct(
        private readonly VisibleArtists $artists,
        private readonly MediaUrls $media,
    ) {}

    /**
     * "Tattoo artist" mode: name / city / state / style, optionally within `miles` (default 50) of a ZIP.
     *
     * @param  array<string, mixed>  $f
     * @return array{data: list<array<string, mixed>>, meta: array<string, int>}
     */
    public function searchArtists(array $f): array
    {
        $near = ! empty($f['zip']) ? $this->near((string) $f['zip'], (int) ($f['miles'] ?? 50)) : null;
        $like = fn (string $v): string => '%'.addcslashes($v, '%_').'%';

        $query = $this->artists->query()
            ->leftJoin('artist_data', 'artist_data.artist_id', '=', 'users.id')
            ->select('users.*')
            ->with('artistData')
            ->when($f['q'] ?? null, fn (Builder $q, string $t) => $q->where(fn (Builder $w) => $w->where('users.name', 'like', $like($t))->orWhere('users.username', 'like', $like($t))->orWhere('artist_data.shop_name', 'like', $like($t))))
            ->when($f['city'] ?? null, fn (Builder $q, string $t) => $q->where(fn (Builder $w) => $w->where('users.city', 'like', $like($t))->orWhere('artist_data.shop_address', 'like', $like($t))))
            ->when($f['state'] ?? null, fn (Builder $q, string $t) => $q->where(fn (Builder $w) => $w->where('users.state', 'like', $like($t))->orWhere('artist_data.shop_address', 'like', $like($t))))
            ->when($f['style'] ?? null, fn (Builder $q, $style) => $q->where(fn (Builder $w) => collect(self::SPECIALTIES)->each(fn (string $c) => $w->orWhere("artist_data.{$c}", (string) $style))))
            ->when($near, fn (Builder $q) => $near['apply']($q));

        $sort = (string) ($f['sort'] ?? 'name');
        $query->orderBy(ltrim($sort, '-') === 'createdAt' ? 'users.created_at' : 'users.name', str_starts_with($sort, '-') ? 'desc' : 'asc');

        $page = $this->page($query, $f, 12);
        $rows = collect($page['rows']);
        $ids = $rows->pluck('id')->all();
        $styles = $this->styleTitles($rows->flatMap(fn (User $a) => $this->specialtyIds($a)));
        $covers = Artwork::whereIn('user_id', $ids)->where('is_private', 0)->whereNotNull('image')->orderByDesc('created_at')->get(['user_id', 'image'])->groupBy('user_id');
        $counts = Artwork::whereIn('user_id', $ids)->where('is_private', 0)->groupBy('user_id')->selectRaw('user_id, count(*) as n')->pluck('n', 'user_id');

        return [
            'data' => $rows->map(fn (User $a): array => [
                'id' => $a->id,
                'name' => $a->name,
                'username' => $a->username,
                'city' => $a->city,
                'state' => $a->state,
                'avatarUrl' => $this->media->avatar($a->profile_image),
                'shopName' => $a->artistData?->shop_name ?: null,
                'shopLogoUrl' => $this->media->shopLogo($a->artistData?->shop_logo),
                'hourlyRate' => $this->float($a->artistData?->hourly_rate),
                'yearsInTrade' => $this->int($a->artistData?->years_in_trade),
                'certified' => ($a->artistData?->certified_professionals ?? 'no') === 'yes',
                'styles' => array_slice($this->titles($this->specialtyIds($a), $styles), 0, 4),
                'coverImages' => ($covers[$a->id] ?? collect())->take(3)->map(fn ($w) => $this->media->artwork($w->image))->filter()->values()->all(),
                'artworkCount' => (int) ($counts[$a->id] ?? 0),
                'distanceMiles' => $near['distances'][$a->id] ?? null,
            ])->values()->all(),
            'meta' => $page['meta'],
        ];
    }

    /**
     * "Tattoo image" mode: public artworks of visible artists by style / subject / placement, optionally
     * within `miles` (default 100) of a ZIP. Newest first.
     *
     * @param  array<string, mixed>  $f
     * @return array{data: list<array<string, mixed>>, meta: array<string, int>}
     */
    public function searchImages(array $f): array
    {
        $near = ! empty($f['zip']) ? $this->near((string) $f['zip'], (int) ($f['miles'] ?? 100)) : null;
        $visible = $this->artists->query()->when($near, fn (Builder $q) => $near['apply']($q))->select('users.id');

        $query = Artwork::query()
            ->with(['user.artistData'])
            ->leftJoin('styles', 'styles.id', '=', 'artworks.style_id')
            ->leftJoin('subjects', 'subjects.id', '=', 'artworks.subject_id')
            ->leftJoin('placements', 'placements.id', '=', 'artworks.placement_id')
            ->select('artworks.*', 'styles.title as style_title', 'subjects.title as subject_title', 'placements.title as placement_title')
            ->where('artworks.is_private', 0)
            ->whereNotNull('artworks.image')
            ->whereIn('artworks.user_id', $visible)
            ->when($f['style'] ?? null, fn (Builder $q, $v) => $q->where('artworks.style_id', $v))
            ->when($f['subject'] ?? null, fn (Builder $q, $v) => $q->where('artworks.subject_id', $v))
            ->when($f['placement'] ?? null, fn (Builder $q, $v) => $q->where('artworks.placement_id', $v))
            ->orderByDesc('artworks.created_at')->orderByDesc('artworks.id');

        $page = $this->page($query, $f, 12);

        return [
            'data' => collect($page['rows'])->map(function (Artwork $w) use ($near): array {
                $a = $w->user;

                return [
                    'id' => $w->id,
                    'title' => $w->title,
                    'imageUrl' => $this->media->artwork($w->image),
                    'style' => $w->style_title !== null ? trim((string) $w->style_title) : null,
                    'subject' => $w->subject_title !== null ? trim((string) $w->subject_title) : null,
                    'placement' => $w->placement_title !== null ? trim((string) $w->placement_title) : null,
                    'createdAt' => ShopTime::stamp($w->created_at),
                    'artist' => [
                        'id' => $a?->id,
                        'name' => $a?->name,
                        'city' => $a?->city,
                        'state' => $a?->state,
                        'avatarUrl' => $this->media->avatar($a?->profile_image),
                        'shopName' => $a?->artistData?->shop_name ?: null,
                        'hourlyRate' => $this->float($a?->artistData?->hourly_rate),
                        'yearsInTrade' => $this->int($a?->artistData?->years_in_trade),
                        'certified' => ($a?->artistData?->certified_professionals ?? 'no') === 'yes',
                        'distanceMiles' => $a ? ($near['distances'][$a->id] ?? null) : null,
                    ],
                ];
            })->values()->all(),
            'meta' => $page['meta'],
        ];
    }

    /** Full profile of one visible artist (legacy artist-detail). @return array<string, mixed> */
    public function profile(int $id): array
    {
        $a = $this->artists->query()->with(['artistData', 'timeData'])->whereKey($id)->first()
            ?? throw CustomerRuleViolation::notFound('Artist');
        $p = $a->artistData;
        $today = ShopTime::today();
        $sub = Subscription::where('user_id', $a->id)->where('is_plan_active', 1)->orderByDesc('id')->first();
        $hide = in_array($sub?->tier_state, ['tier_t', 'tier_l'], true);
        $tier2 = $this->tier2OrHigher($sub);
        $licensed = ! $hide && $p?->license_expiration && $p->license_expiration >= $today;
        $bbp = ! $hide && $p?->bbp_expiration && $p->bbp_expiration >= $today;
        $active = fn (Builder $q) => $q->where(fn ($w) => $w->whereNull('from_date')->orWhere('from_date', '<=', $today))->where(fn ($w) => $w->whereNull('to_date')->orWhere('to_date', '>=', $today));

        $banners = BannerImage::where('user_id', $a->id)->whereNotNull('banner_image')->tap($active)->orderByDesc('id')->limit(5)->get();
        $carousels = Carousel::where('user_id', $a->id)->whereNotNull('carousel')->tap($active)->orderByDesc('id')->limit(20)->get();
        $recent = Artwork::where('user_id', $a->id)->where('is_private', 0)->whereNotNull('image')->orderByDesc('created_at')->limit(3)->pluck('image');
        $travel = TravelDestination::where('artist_id', $a->id)->where('show_on_profile', 1)->whereDate('end_date', '>=', $today)
            ->where(fn ($q) => $q->whereNull('show_on_date')->orWhereDate('show_on_date', '<=', $today))->orderBy('start_date')->limit(20)->get();
        $styles = $this->styleTitles(collect($this->specialtyIds($a)));
        $tt = $a->timeData;
        $list = fn (?string $v): array => array_values(array_filter(array_map('trim', explode(',', (string) $v)), 'strlen'));
        $clean = fn (?string $v): ?string => $v ? (preg_replace('/\s+/', '', $v) ?: null) : null;
        $address = $p?->shop_address ?: ($a->address ?: (implode(', ', array_filter([$a->city, $a->state, $a->zipcode])) ?: null));

        return [
            'id' => $a->id,
            'name' => $a->name,
            'username' => $a->username,
            'avatarUrl' => $this->media->avatar($a->profile_image),
            'bannerUrl' => $this->media->banner($banners->first()?->banner_image),
            'coverUrl' => null,
            'collage' => $recent->map(fn ($i) => $this->media->artwork($i))->filter()->values()->all(),
            'banners' => $banners->map(fn ($b) => ['id' => $b->id, 'url' => $this->media->banner($b->banner_image), 'description' => $b->description])->values()->all(),
            'shopName' => $p?->shop_name ?: null,
            'shopLogoUrl' => $this->media->shopLogo($p?->shop_logo),
            'address' => $address,
            'city' => $a->city,
            'state' => $a->state,
            'zipcode' => $a->zipcode,
            'mapUrl' => $clean($p?->google_map_api) ?: ($address ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address) : null),
            'contact' => $hide ? null : [
                'phone' => $a->phone,
                'email' => $p?->shop_email ?: $a->email,
                'website' => $clean($p?->shop_website),
                'instagram' => $clean($p?->insta_handle),
                'facebook' => $clean($p?->facebook_handle),
                'youtube' => $clean($p?->youtube_handle),
                'twitter' => $clean($p?->twitter_handle),
                'yelp' => $clean($p?->yelp_api),
                'googleMap' => $clean($p?->google_map_api),
            ],
            'hourlyRate' => $this->float($p?->hourly_rate),
            'yearsInTrade' => $this->int($p?->years_in_trade),
            'certified' => ($p?->certified_professionals ?? 'no') === 'yes',
            'badgesHidden' => $hide,
            'licensed' => (bool) $licensed,
            'bbpCompliant' => (bool) $bbp,
            'topRated' => ! $hide && $tier2,
            'verified' => ! $hide && (bool) $a->artist_verified && ($licensed || $bbp),
            'consentCompliant' => ! $hide && DB::table('tatto_form')->where('artist_id', $a->id)->exists(),
            'latestWork' => $carousels->map(fn ($c) => ['id' => $c->id, 'url' => $this->media->carousel($c->carousel), 'description' => $c->description])->values()->all(),
            'virtualTour' => $this->tour($p?->matterport_virtual_tour),
            'tour360' => [],
            'introVideo' => $tier2 ? $this->introVideo($p?->introduction_video_type, $p?->introduction_video) : null,
            'depositAmount' => (float) ($p?->deposit_amount ?? 0),
            'styles' => $this->titles($this->specialtyIds($a), $styles),
            'languages' => $p?->language_spoken ?: null,
            'uniqueOfferings' => $p?->unique_offerings ?: null,
            'wontDo' => $p?->wont_do ?: null,
            'paymentMethods' => array_values(array_unique(array_map(fn ($m) => $m === 'Venomo' ? 'Venmo' : $m, $list($p?->payment_method)))),
            'amenities' => $p ? array_values(array_map(fn ($k) => self::AMENITIES[$k], array_filter(array_keys(self::AMENITIES), fn ($k) => ($p->{$k} ?? 'no') === 'yes'))) : [],
            'hours' => collect(['monday' => 'monday', 'tuesday' => 'tuesday', 'wednesday' => 'wednesday', 'thursday' => 'thrusday', 'friday' => 'friday', 'saturday' => 'saterday', 'sunday' => 'sunday'])
                ->map(function (string $col, string $day) use ($tt): array {
                    $from = $tt?->{"{$col}_from"};
                    $to = $tt?->{"{$col}_to"};
                    $closed = ! $tt || ! $from || ! $to || ($from === '00:00' && $to === '00:00') || $to <= $from;

                    return ['day' => $day, 'from' => $closed ? null : $from, 'to' => $closed ? null : $to, 'closed' => $closed];
                })->values()->all(),
            'travel' => $travel->map(fn (TravelDestination $t): array => [
                'id' => $t->id,
                'destinationName' => $t->destination_name,
                'isConvention' => (bool) preg_match('/convention/i', (string) $t->destination_name),
                'address' => implode(', ', array_filter([$t->address, $t->address_line_2])),
                'city' => $t->city,
                'state' => $t->state,
                'country' => $t->country,
                'zipCode' => $t->zip_code,
                'startDate' => ShopTime::day($t->start_date),
                'endDate' => ShopTime::day($t->end_date),
                'mapUrl' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(implode(' ', [$t->address, $t->city, $t->state, $t->zip_code])),
            ])->values()->all(),
            'artworkCount' => Artwork::where('user_id', $a->id)->where('is_private', 0)->count(),
        ];
    }

    /** Public gallery, newest first. @return array{data: list<array<string, mixed>>, meta: array<string, int>} */
    public function artworks(int $id, int $page, int $pageSize): array
    {
        $this->artists->query()->whereKey($id)->exists() || throw CustomerRuleViolation::notFound('Artist');
        $query = Artwork::query()
            ->leftJoin('styles', 'styles.id', '=', 'artworks.style_id')
            ->leftJoin('subjects', 'subjects.id', '=', 'artworks.subject_id')
            ->leftJoin('placements', 'placements.id', '=', 'artworks.placement_id')
            ->select('artworks.*', 'styles.title as style_title', 'subjects.title as subject_title', 'placements.title as placement_title')
            ->where('artworks.user_id', $id)->where('artworks.is_private', 0)->whereNotNull('artworks.image')
            ->orderByDesc('artworks.created_at');
        $total = (clone $query)->count();
        $rows = $query->forPage($page, $pageSize)->get();

        return [
            'data' => $rows->map(fn (Artwork $w): array => [
                'id' => $w->id,
                'title' => $w->title,
                'imageUrl' => $this->media->artwork($w->image),
                'style' => $w->style_title !== null ? trim((string) $w->style_title) : null,
                'subject' => $w->subject_title !== null ? trim((string) $w->subject_title) : null,
                'placement' => $w->placement_title !== null ? trim((string) $w->placement_title) : null,
                'createdAt' => ShopTime::stamp($w->created_at),
            ])->values()->all(),
            'meta' => ['page' => $page, 'pageSize' => $pageSize, 'total' => $total, 'pageCount' => max(1, (int) ceil($total / $pageSize)), 'lastPage' => max(1, (int) ceil($total / $pageSize))],
        ];
    }

    /** Filter lookups: styles, subjects, placements and body map zones. @return array<string, mixed> */
    public function lookups(BodyZones $zones): array
    {
        $pick = fn (string $table): array => DB::table($table)->orderBy('title')->get(['id', 'title'])->map(fn ($r) => ['id' => $r->id, 'title' => trim((string) $r->title)])->all();

        return [
            'styles' => $pick('styles'),
            'subjects' => $pick('subjects'),
            'placements' => $pick('placements'),
            'bodyPlacements' => $zones->lookups(),
        ];
    }

    // ───────────────────────── helpers ─────────────────────────

    /**
     * Artists within `miles` of the ZIP. When the ZIP can't be placed, the legacy exact match: artist
     * ZIP equals it, or the address mentions it.
     *
     * @return array{apply: \Closure(Builder): void, distances: array<int, float>}
     */
    private function near(string $zip, int $miles): array
    {
        $centre = $this->zipCentre($zip);
        if ($centre === null) {
            return [
                'apply' => fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('users.zipcode', $zip)->orWhere('users.address', 'like', "%{$zip}%")
                    ->orWhereIn('users.id', DB::table('artist_data')->where('shop_address', 'like', "%{$zip}%")->select('artist_id'))),
                'distances' => [],
            ];
        }
        $rows = DB::table('users')->leftJoin('artist_data', 'artist_data.artist_id', '=', 'users.id')
            ->where('users.type', 'artist')
            ->get(['users.id', 'users.latitude', 'users.longitude', 'artist_data.shop_latitude', 'artist_data.shop_longitude']);
        $distances = [];
        foreach ($rows as $r) {
            $lat = is_numeric($r->shop_latitude) ? (float) $r->shop_latitude : (is_numeric($r->latitude) ? (float) $r->latitude : null);
            $lng = is_numeric($r->shop_longitude) ? (float) $r->shop_longitude : (is_numeric($r->longitude) ? (float) $r->longitude : null);
            if ($lat === null || $lng === null) {
                continue;
            }
            $d = $this->miles($centre, ['lat' => $lat, 'lng' => $lng]);
            if ($d <= $miles) {
                $distances[(int) $r->id] = round($d, 1);
            }
        }
        $ids = array_keys($distances);

        return [
            'apply' => fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereIn('users.id', $ids ?: [0])
                ->orWhere(fn (Builder $x) => $x->where('users.zipcode', $zip)->whereNull('users.latitude'))),
            'distances' => $distances,
        ];
    }

    /** @return array{lat: float, lng: float}|null */
    private function zipCentre(string $zip): ?array
    {
        $key = config('services.google.maps_key');
        if ($key) {
            try {
                $res = Http::timeout(5)->get('https://maps.googleapis.com/maps/api/geocode/json', ['address' => $zip, 'components' => 'country:US', 'key' => $key])->json();
                $loc = $res['results'][0]['geometry']['location'] ?? null;
                if (($res['status'] ?? null) === 'OK' && $loc) {
                    return ['lat' => (float) $loc['lat'], 'lng' => (float) $loc['lng']];
                }
            } catch (\Throwable) {
                // Fall back to accounts already geocoded in that ZIP.
            }
        }
        $avg = DB::table('users')->where('zipcode', $zip)->whereNotNull('latitude')->whereNotNull('longitude')
            ->where('latitude', '!=', '')->selectRaw('avg(latitude) as lat, avg(longitude) as lng')->first();

        return $avg && $avg->lat !== null ? ['lat' => (float) $avg->lat, 'lng' => (float) $avg->lng] : null;
    }

    /** @param array{lat: float, lng: float} $a @param array{lat: float, lng: float} $b */
    private function miles(array $a, array $b): float
    {
        $rad = fn (float $d): float => $d * M_PI / 180;
        $h = sin($rad($b['lat'] - $a['lat']) / 2) ** 2 + cos($rad($a['lat'])) * cos($rad($b['lat'])) * sin($rad($b['lng'] - $a['lng']) / 2) ** 2;

        return 2 * 6371 * asin(min(1, sqrt($h))) * 0.621371;
    }

    /**
     * @param  array<string, mixed>  $f
     * @return array{rows: Collection<int, mixed>, meta: array<string, int>}
     */
    private function page(Builder $query, array $f, int $default): array
    {
        $pageSize = min(48, max(1, (int) ($f['pageSize'] ?? $default)));
        $p = $query->paginate($pageSize, ['*'], 'page', max(1, (int) ($f['page'] ?? 1)));

        return ['rows' => collect($p->items()), 'meta' => ['page' => $p->currentPage(), 'pageSize' => $p->perPage(), 'total' => $p->total(), 'lastPage' => $p->lastPage(), 'pageCount' => $p->lastPage()]];
    }

    /** @return list<string> */
    private function specialtyIds(User $a): array
    {
        $p = $a->artistData;

        return $p ? array_values(array_filter(array_map(fn (string $c) => (string) ($p->{$c} ?? ''), self::SPECIALTIES), fn ($v) => ctype_digit($v))) : [];
    }

    /** @return Collection<int, string> */
    private function styleTitles(Collection $ids): Collection
    {
        $ids = $ids->filter()->unique()->values();

        return $ids->isEmpty() ? collect() : Style::whereIn('id', $ids)->pluck('title', 'id')->map(fn ($t) => trim((string) $t));
    }

    /** @param list<string> $ids @return list<string> */
    private function titles(array $ids, Collection $map): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($i) => $map[(int) $i] ?? null, $ids))));
    }

    /** Legacy `hasTier2OrHigher`: running "Limited" trial, or a Paid / Processing plan priced at or above plan #2. */
    private function tier2OrHigher(?Subscription $sub): bool
    {
        if ($sub === null) {
            return false;
        }
        if ($sub->plan_name === 'Limited' && $sub->status === 'Active') {
            return true;
        }
        if (! in_array($sub->status, ['Paid', 'Processing Payment'], true)) {
            return false;
        }
        $tier2 = (float) (SubscriptionPlan::whereKey(2)->value('price') ?? 50);
        $price = (float) ($sub->subscription_plan ?: $sub->amount_paid ?: 0);

        return $price >= $tier2;
    }

    private function link(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        if (preg_match('/src=["\']([^"\']+)["\']/i', $value, $m)) {
            $value = $m[1];
        }
        $value = trim($value);

        return preg_match('#^https?://#i', $value) ? $value : null;
    }

    /** 360° tour link; Matterport / Kuula tours can be embedded. @return array{url: string, embed: bool}|null */
    private function tour(?string $value): ?array
    {
        $src = $this->link($value);
        if ($src === null) {
            return null;
        }
        $host = (string) parse_url($src, PHP_URL_HOST);
        if (str_ends_with($host, 'matterport.com')) {
            $src .= (str_contains($src, '?') ? '&' : '?').'dh=0&fp=0';
        }
        if (str_ends_with($host, 'kuula.co')) {
            $src = str_replace('/post/', '/share/', $src);
        }

        return ['url' => $src, 'embed' => (bool) preg_match('/(^|\.)(matterport\.com|kuula\.co)$/', $host)];
    }

    /** @return array{kind: string, url: string}|null */
    private function introVideo(?string $type, ?string $value): ?array
    {
        if (! $value) {
            return null;
        }
        if (strtolower((string) $type) === 'upload') {
            return ['kind' => 'file', 'url' => asset('storage/IntroductionVideo/'.$value)];
        }
        $src = $this->link($value);
        if ($src === null) {
            return null;
        }
        $u = parse_url($src);
        $host = $u['host'] ?? '';
        parse_str($u['query'] ?? '', $qs);
        $yt = str_ends_with($host, 'youtube.com') && ($u['path'] ?? '') === '/watch' ? ($qs['v'] ?? null) : ($host === 'youtu.be' ? ltrim($u['path'] ?? '', '/') : null);
        if ($yt && preg_match('/^[\w-]{6,20}$/', $yt)) {
            return ['kind' => 'embed', 'url' => "https://www.youtube-nocookie.com/embed/{$yt}"];
        }
        if ($host === 'vimeo.com' && preg_match('#^/(\d+)#', $u['path'] ?? '', $m)) {
            return ['kind' => 'embed', 'url' => "https://player.vimeo.com/video/{$m[1]}"];
        }
        if (str_contains($host, 'youtube.com') || str_contains($host, 'player.vimeo.com')) {
            return ['kind' => 'embed', 'url' => $src];
        }

        return ['kind' => 'link', 'url' => $src];
    }

    private function float(mixed $v): ?float
    {
        return $v !== null && $v !== '' && is_numeric($v) ? (float) $v : null;
    }

    private function int(mixed $v): ?int
    {
        return $v !== null && $v !== '' && is_numeric($v) ? (int) $v : null;
    }
}
