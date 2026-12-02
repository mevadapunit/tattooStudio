<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Services;

use App\core\artist\ArtistInterface;
use App\Domain\PublicSite\Support\PublicFiles;
use App\Models\Artwork;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * /artist-profile search (ArtistController@allArtistList / loadMoreArtists through the same repository):
 * artists by name, style, ZIP + miles, or public tattoo images by style, subject, placement, artist and
 * ZIP + miles. A ZIP is geocoded for a radius search; with no match, artists whose address mentions it.
 */
final class ArtistDirectorySearch
{
    public const MILES = ['25', '50', '75', '100'];

    public function __construct(
        private readonly ArtistInterface $artists,
        private readonly ZipGeocoder $geocoder,
        private readonly PublicFiles $files,
    ) {}

    /**
     * @param  array{mode: string, name: string, style: string, subject: string, placement: string, zip: string, miles: string, page: int, pageSize: int}  $f
     * @return array{data: Collection<int, array<string, mixed>>, meta: array<string, int>}
     */
    public function search(array $f): array
    {
        $image = $f['mode'] === 'image';
        $miles = in_array($f['miles'], self::MILES, true) ? $f['miles'] : ($image ? '100' : '50');
        $filters = [
            'artist_name' => $f['name'],
            'zip_code' => $f['zip'],
            'distance' => $miles,
            'style' => $f['style'],
            'subject' => $image ? $f['subject'] : '',
            'placement' => $image ? $f['placement'] : '',
            'page' => $f['page'],
            'per_page' => $f['pageSize'],
            'filter_type' => $f['mode'],
        ];
        if ($f['zip'] !== '' && ($geo = $this->geocoder->locate($f['zip']))) {
            $filters['latitude'] = $geo['lat'];
            $filters['longitude'] = $geo['lng'];
        }

        $result = $this->page($filters, $f['mode'], $f['page']);
        if ($result->isEmpty() && $f['zip'] !== '') {
            $result = $this->byAddress($filters, $f['mode'], $f['zip'], $f['page'], $f['pageSize']);
        }

        $rows = collect($result->items());
        $data = $image ? $rows->map(fn ($w) => $this->imageCard($w)) : $this->artistCards($rows);

        return [
            'data' => $data->values(),
            'meta' => ['page' => $result->currentPage(), 'pageSize' => $f['pageSize'], 'total' => $result->total(), 'pageCount' => max(1, $result->lastPage())],
        ];
    }

    /** The repository reads ?page from the request; pin it to the asked page. */
    private function page(array $filters, string $mode, int $page): LengthAwarePaginator
    {
        Paginator::currentPageResolver(fn () => $page);
        try {
            return $this->artists->getFilteredArtistsWeb($filters, $mode);
        } finally {
            Paginator::currentPageResolver(fn ($name = 'page') => (int) request()->input($name, 1) ?: 1);
        }
    }

    /** No match near the ZIP: results (without coordinates) whose address mentions it. */
    private function byAddress(array $filters, string $mode, string $zip, int $page, int $pageSize): LengthAwarePaginator
    {
        $all = $this->page(['per_page' => 1000] + array_diff_key($filters, array_flip(['zip_code', 'latitude', 'longitude', 'per_page'])), $mode, 1);
        $hits = collect($all->items())->filter(fn ($a) => ! empty($a->address) && str_contains((string) $a->address, $zip))->values();

        return new LengthAwarePaginator($hits->forPage($page, $pageSize)->values(), $hits->count(), $pageSize, $page);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function artistCards(Collection $rows): Collection
    {
        // One query for every card's latest public pieces (the picture when there's no profile photo).
        $covers = Artwork::query()->public()->whereIn('user_id', $rows->pluck('id'))->whereNotNull('image')->latest()->get(['user_id', 'image'])
            ->groupBy('user_id')->map(fn ($g) => $g->take(3)->map(fn ($w) => $this->files->url('ArtworkImage', $w->image))->values());

        return $rows->map(function ($a) use ($covers) {
            $d = $a->artistData;

            return [
                'ref' => (string) $a->id,
                'name' => $a->name,
                'username' => $a->username,
                'city' => $a->city,
                'state' => $a->state,
                'avatarUrl' => $this->files->existing('ProfileImage', $a->profile_image),
                'shopName' => ($d->shop_name ?? null) ?: null,
                'hourlyRate' => isset($d->hourly_rate) && $d->hourly_rate !== '' ? (float) $d->hourly_rate : null,
                'yearsInTrade' => isset($d->years_in_trade) && $d->years_in_trade !== '' ? (int) $d->years_in_trade : null,
                'certified' => ($d->certified_professionals ?? 'no') === 'yes',
                'coverImages' => $covers[$a->id] ?? [],
                'distanceMiles' => isset($a->distance) ? round((float) $a->distance, 1) : null,
            ];
        });
    }

    /** @return array<string, mixed> */
    private function imageCard(object $w): array
    {
        $d = $w->artistData ?? null;

        return [
            'ref' => (string) $w->id,
            'title' => $w->title ?: 'Tattoo',
            'imageUrl' => $this->files->url('ArtworkImage', $w->image),
            'style' => trim((string) $w->style),
            'subject' => trim((string) $w->subject),
            'placement' => trim((string) $w->placement),
            'artist' => [
                'ref' => (string) ($w->user_id ?? $d->artist_id ?? ''),
                'username' => $w->username,
                'name' => $w->name,
                'city' => $w->city,
                'state' => $w->state,
                'avatarUrl' => $this->files->existing('ProfileImage', $w->profile_image),
                'shopName' => ($d->shop_name ?? null) ?: null,
                'hourlyRate' => isset($d->hourly_rate) && $d->hourly_rate !== '' ? (float) $d->hourly_rate : null,
                'yearsInTrade' => isset($d->years_in_trade) && $d->years_in_trade !== '' ? (int) $d->years_in_trade : null,
                'certified' => ($d->certified_professionals ?? 'no') === 'yes',
                'distanceMiles' => isset($w->distance) ? round((float) $w->distance, 1) : null,
            ],
        ];
    }
}
