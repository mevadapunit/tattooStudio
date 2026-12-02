<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Services;

use App\Domain\PublicSite\Support\PublicFiles;
use App\Models\ConventionSubmission;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/** /convention/{id}/{slug} detail (tattoome-next ConventionDetailData): approved conventions only. */
final class ConventionPresenter
{
    private const TZ = 'America/Los_Angeles';

    public function __construct(private readonly PublicFiles $files) {}

    /** Legacy card badge (Los Angeles "today"): EXPIRED, TODAY, LIVE, SOON (within 7 days) or UPCOMING. */
    public function status(?string $start, ?string $end): string
    {
        $today = CarbonImmutable::now(self::TZ)->startOfDay();
        $s = CarbonImmutable::parse((string) $start, self::TZ)->startOfDay();
        $e = CarbonImmutable::parse((string) $end, self::TZ)->startOfDay();

        return match (true) {
            $today->gt($e) => 'EXPIRED',
            $today->eq($s) => 'TODAY',
            $today->gt($s) => 'LIVE',
            $today->diffInDays($s) <= 7 => 'SOON',
            default => 'UPCOMING',
        };
    }

    /** @return array<string, mixed> */
    public function present(ConventionSubmission $c): array
    {
        $day = fn ($v) => $v ? substr((string) $v, 0, 10) : null;

        return [
            'id' => (int) $c->iConventionSubmissionId,
            'code' => (string) $c->iConventionSubmissionId,
            'slug' => Str::slug((string) $c->vEventName) ?: 'event',
            'name' => $c->vEventName,
            'eventId' => $c->vEventId ?: null,
            'email' => $c->vEmail ?: null,
            'locationName' => $c->vEventLocationName ?: null,
            'streetAddress' => $c->vStreetAddress ?: null,
            'city' => $c->vCity ?: null,
            'state' => $c->vState ?: null,
            'zip' => $c->vZip ?: null,
            'startDate' => $day($c->dEventStartDate),
            'endDate' => $day($c->dEventEndDate),
            'status' => $this->status($c->dEventStartDate, $c->dEventEndDate),
            'description' => (string) $c->tEventDescription,
            'tickets' => $this->http($c->vTickets),
            'website' => $this->http($c->vWebsite),
            'facebook' => $this->http($c->vFacebook),
            'instagram' => $this->http($c->vInstagram),
            'boothInformation' => $c->tBoothInformation ?: null,
            'numberOfArtists' => $c->iNumberOfTattooArtists ? (int) $c->iNumberOfTattooArtists : null,
            'numberOfVendors' => $c->iNumberOfVendors ? (int) $c->iNumberOfVendors : null,
            'contactPerson' => $c->vContactPerson ?: null,
            'contactEmail' => $c->vContactEmail ?: null,
            'phoneNumber' => $c->vPhoneNumber ?: null,
            'bannerUrl' => $this->files->url(null, $c->vEventBanner),
            'images' => $c->eventImages->map(fn ($i) => ['url' => $this->files->url(null, $i->vImagePath), 'name' => (string) ($i->vImageName ?? '')])->filter(fn ($i) => $i['url'])->values(),
        ];
    }

    private function http(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || preg_match('#^(?!https?://)[a-z][a-z0-9+.-]*:#i', $url)) {
            return null;
        }

        return preg_match('#^https?://#i', $url) ? $url : 'https://'.ltrim($url, '/');
    }
}
