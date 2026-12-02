<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** ZIP code → lat/lng with Google's geocoder (ArtistController::getLatLongFromZip), cached for a day. */
final class ZipGeocoder
{
    /** @return array{lat: float, lng: float}|null */
    public function locate(string $zip): ?array
    {
        $key = config('services.google.maps_key');
        if (! is_string($key) || $key === '' || $zip === '') {
            return null;
        }

        return Cache::remember('public:geocode:'.$zip, 86_400, function () use ($zip, $key): ?array {
            try {
                $data = Http::timeout(8)->get('https://maps.googleapis.com/maps/api/geocode/json', ['address' => $zip, 'key' => $key])->json();
                if (($data['status'] ?? null) === 'OK') {
                    $loc = $data['results'][0]['geometry']['location'];

                    return ['lat' => (float) $loc['lat'], 'lng' => (float) $loc['lng']];
                }
            } catch (\Throwable) {
                // No position: the caller falls back to matching the ZIP in addresses.
            }

            return null;
        });
    }
}
