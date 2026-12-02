<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Queries;

use App\Domain\PublicSite\Services\ZipGeocoder;
use App\Domain\PublicSite\Support\PublicFiles;
use App\Models\Style;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * /artist-locator pins (artistLocatorAjax; tattoome-next GET /public/site/locator): every visible artist with a
 * position, or those within `miles` (default 50) of a ZIP code or of the visitor's position, nearest first.
 * The shop's position wins over the account's. A ZIP that can't be placed matches artists whose address has it.
 */
final class ArtistLocatorQuery
{
    private const EARTH_MILES = 3958.8;

    public function __construct(
        private readonly PublicArtistQuery $artists,
        private readonly ZipGeocoder $geocoder,
        private readonly PublicFiles $files,
    ) {}

    /** @return array{miles: ?int, artists: Collection<int, array<string, mixed>>} */
    public function find(string $zip, int $miles, ?float $lat, ?float $lng): array
    {
        $all = $this->artists->visible()->with('artistData')->orderBy('name')->limit(500)->get();
        $center = $zip !== '' ? $this->geocoder->locate($zip) : ($lat !== null && $lng !== null ? ['lat' => $lat, 'lng' => $lng] : null);
        $titles = Style::query()->pluck('title', 'id');

        $rows = $all->map(fn (User $a) => $this->row($a, $titles));
        if ($center) {
            $rows = $rows->map(function (array $r) use ($center) {
                $r['distanceMiles'] = $r['lat'] !== null && $r['lng'] !== null ? round($this->miles($center, $r), 1) : null;

                return $r;
            })->filter(fn (array $r) => $r['distanceMiles'] !== null && $r['distanceMiles'] <= $miles)->sortBy('distanceMiles');
        } elseif ($zip !== '') {
            $rows = $all->filter(fn (User $a) => str_contains((string) $a->address, $zip) || (string) $a->zipcode === $zip)->map(fn (User $a) => $this->row($a, $titles));
        } else {
            $rows = $rows->filter(fn (array $r) => $r['lat'] !== null && $r['lng'] !== null);
        }

        return ['miles' => $zip !== '' || $center ? $miles : null, 'artists' => $rows->values()];
    }

    /** @return array<string, mixed> */
    private function row(User $a, Collection $titles): array
    {
        $d = $a->artistData;
        $shop = $d && is_numeric($d->shop_latitude) && is_numeric($d->shop_longitude);
        $styles = [];
        foreach (['specialty', 'specialty2', 'specialty3', 'specialty4', 'specialty5'] as $f) {
            if ($d && ! empty($d->$f) && isset($titles[$d->$f])) {
                $styles[] = trim((string) $titles[$d->$f]);
            }
        }

        return [
            'ref' => (string) $a->id,
            'name' => $a->name,
            'username' => $a->username,
            'avatarUrl' => $this->files->existing('ProfileImage', $a->profile_image),
            'shopName' => ($d->shop_name ?? null) ?: null,
            'address' => ($d->shop_address ?? null) ?: (implode(', ', array_filter([$a->address, $a->city, $a->state, $a->zipcode])) ?: null),
            'city' => $a->city,
            'state' => $a->state,
            'certified' => ($d->certified_professionals ?? 'no') === 'yes',
            'hourlyRate' => isset($d->hourly_rate) && $d->hourly_rate !== '' ? (float) $d->hourly_rate : null,
            'yearsInTrade' => isset($d->years_in_trade) && $d->years_in_trade !== '' ? (int) $d->years_in_trade : null,
            'styles' => $styles,
            'lat' => $shop ? (float) $d->shop_latitude : (is_numeric($a->latitude) ? (float) $a->latitude : null),
            'lng' => $shop ? (float) $d->shop_longitude : (is_numeric($a->longitude) ? (float) $a->longitude : null),
            'distanceMiles' => null,
        ];
    }

    /** Great-circle distance in miles. */
    private function miles(array $from, array $to): float
    {
        $dLat = deg2rad($to['lat'] - $from['lat']);
        $dLng = deg2rad($to['lng'] - $from['lng']);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($from['lat'])) * cos(deg2rad($to['lat'])) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_MILES * asin(min(1.0, sqrt($h)));
    }
}
