<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Queries;

use App\Domain\PublicSite\Support\PublicFiles;
use App\Models\TravelDestination;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * /artist-travelling (tattoome-next GET /public/site/travelling): guest spots and conventions the artist shows on
 * their profile, published and not over, of visible artists; filtered by the start date's year / month and the
 * state; city A-Z, then artist name.
 */
final class TravellingQuery
{
    private const TZ = 'America/Los_Angeles';

    public function __construct(private readonly PublicFiles $files) {}

    /** @return Builder<TravelDestination> */
    private function visible(): Builder
    {
        $today = CarbonImmutable::now(self::TZ)->toDateString();

        return TravelDestination::query()
            ->where('show_on_profile', true)
            ->whereDate('end_date', '>=', $today)
            ->where(fn (Builder $q) => $q->whereNull('show_on_date')->orWhereDate('show_on_date', '<=', $today))
            ->whereHas('artist', fn (Builder $a) => $a->where('type', 'artist')->where('account_hold', 0));
    }

    /** @return array{years: list<int>, states: list<string>} */
    public function options(): array
    {
        $rows = $this->visible()->limit(2000)->get(['start_date', 'state']);

        return [
            'years' => $rows->map(fn ($r) => (int) substr((string) $r->start_date, 0, 4))->filter()->unique()->sort()->values()->all(),
            'states' => $rows->pluck('state')->map(fn ($s) => trim((string) $s))->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all(),
        ];
    }

    /** @return array{data: mixed, meta: array<string, int>} */
    public function page(?int $year, ?int $month, string $state, int $page, int $pageSize): array
    {
        $q = $this->visible()
            ->with(['artist:id,name,username,profile_image', 'artist.artistData:id,artist_id,shop_name'])
            ->when($year, fn (Builder $q) => $q->whereYear('start_date', $year))
            ->when($month, fn (Builder $q) => $q->whereMonth('start_date', $month))
            ->when($state !== '', fn (Builder $q) => $q->where('state', $state))
            ->orderBy('city')
            ->orderBy(User::query()->select('name')->whereColumn('users.id', 'travel_destinations.artist_id'))
            ->orderBy('start_date');
        $p = $q->paginate($pageSize, ['*'], 'page', $page);

        return [
            'data' => collect($p->items())->map(fn (TravelDestination $t) => [
                'ref' => (string) $t->id,
                'destinationName' => $t->destination_name,
                'kind' => preg_match('/convention/i', (string) $t->destination_name) ? 'Tattoo Convention' : (preg_match('/expo/i', (string) $t->destination_name) ? 'Tattoo Expo' : 'Guest Spot'),
                'address' => implode(', ', array_filter([$t->address, $t->address_line_2])),
                'city' => $t->city,
                'state' => $t->state,
                'country' => $t->country,
                'zipCode' => $t->zip_code,
                'startDate' => $t->start_date ? substr((string) $t->start_date, 0, 10) : null,
                'endDate' => $t->end_date ? substr((string) $t->end_date, 0, 10) : null,
                'mapUrl' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(implode(', ', array_filter([$t->address, $t->city, $t->state]))),
                'artist' => [
                    'ref' => (string) $t->artist->id,
                    'name' => $t->artist->name,
                    'username' => $t->artist->username,
                    'avatarUrl' => $this->files->existing('ProfileImage', $t->artist->profile_image),
                    'shopName' => $t->artist->artistData?->shop_name ?: null,
                ],
            ])->values(),
            'meta' => ['page' => $p->currentPage(), 'pageSize' => $pageSize, 'total' => $p->total(), 'pageCount' => max(1, $p->lastPage())],
        ];
    }
}
