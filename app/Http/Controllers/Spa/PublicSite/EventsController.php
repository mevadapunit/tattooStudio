<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\PublicSite;

use App\Domain\PublicSite\Queries\TravellingQuery;
use App\Domain\PublicSite\Services\ConventionPresenter;
use App\Http\Controllers\Spa\SpaController;
use App\Models\ConventionSubmission;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Public event pages: approved conventions (/conventions, /convention/{id}/{slug}) and travelling
 * artists (/artist-travelling). Same queries as ConventionSubmissionController@listing /
 * filterOptions / detail and artist\TravelController@artistsTravelling / loadMoreTravelingArtists.
 */
final class EventsController extends SpaController
{
    public function __construct(private readonly ConventionPresenter $presenter) {}

    /** `?year=&month=&state=&page=`: 12 per page; year defaults to this year. */
    public function conventions(Request $request): JsonResponse
    {
        [$year, $month] = $this->yearMonth($request);
        $query = $this->approvedIn($year, $month)->when($request->filled('state'), fn ($q) => $q->where('vState', (string) $request->query('state')));
        $p = $query->orderBy('dEventStartDate', 'desc')->paginate(12, ['*'], 'page', max(1, (int) $request->query('page', 1)));

        $dbYears = ConventionSubmission::where('eStatus', 'Approved')
            ->selectRaw('YEAR(dEventStartDate) as start_year, YEAR(dEventEndDate) as end_year')->get()
            ->flatMap(fn ($r) => $r->start_year && $r->end_year ? range($r->start_year, $r->end_year) : []);
        $now = (int) now(self::TZ)->year;
        $years = $dbYears->merge(range($now, $now - 5))->push($year)->unique()->sortDesc()->values();

        return response()->json([
            'data' => collect($p->items())->map(fn ($c) => $this->card($c))->values(),
            'meta' => ['page' => $p->currentPage(), 'total' => $p->total(), 'hasMore' => $p->hasMorePages()],
            'year' => $year,
            'years' => $years,
        ]);
    }

    /** conventions.filterOptions: states for the year/month, months for the year/state. */
    public function conventionFilters(Request $request): JsonResponse
    {
        [$year, $month] = $this->yearMonth($request);
        $state = $request->filled('state') ? (string) $request->query('state') : null;

        $states = $this->approvedIn($year, $month)->pluck('vState')->filter()->unique()->sort()->values();

        $rows = $this->approvedIn($year, null)->when($state, fn ($q) => $q->where('vState', $state))->get(['dEventStartDate', 'dEventEndDate']);
        $yearStart = Carbon::create($year, 1, 1)->startOfYear();
        $yearEnd = Carbon::create($year, 12, 31)->endOfYear();
        $months = collect();
        foreach ($rows as $row) {
            $start = Carbon::parse($row->dEventStartDate)->max($yearStart);
            $end = Carbon::parse($row->dEventEndDate)->min($yearEnd);
            foreach (CarbonPeriod::create($start->copy()->startOfMonth(), '1 month', $end->copy()->startOfMonth()) as $d) {
                $months->push($d->month);
            }
        }

        return response()->json(['states' => $states, 'months' => $months->unique()->sort()->values()]);
    }

    /** /convention/{id}/{slug}: approved conventions only (the Blade page showed any id, pending ones included). */
    public function convention(int $id): JsonResponse
    {
        $c = ConventionSubmission::with('eventImages')->where('eStatus', 'Approved')->find($id) ?? $this->notFound('This event');

        return response()->json($this->presenter->present($c));
    }

    /** /artist-travelling: `?year=&month=&state=&page=&pageSize=` (12 a page). */
    public function travelling(Request $request, TravellingQuery $query): JsonResponse
    {
        $year = (int) $request->query('year');
        $month = (int) $request->query('month');

        return response()->json($query->page(
            $year >= 2000 && $year <= 2100 ? $year : null,
            $month >= 1 && $month <= 12 ? $month : null,
            mb_substr(trim((string) $request->query('state', '')), 0, 60),
            max(1, min(500, (int) $request->query('page', 1))),
            max(1, min(24, (int) $request->query('pageSize', 12))),
        ));
    }

    /** /artist-travelling filter choices: years and states with upcoming public trips. */
    public function travellingOptions(TravellingQuery $query): JsonResponse
    {
        return response()->json($query->options());
    }

    // ───────────────────────────── helpers ─────────────────────────────

    private function yearMonth(Request $request): array
    {
        $year = (int) $request->query('year') ?: (int) now(self::TZ)->year;
        $year = max(2000, min(2100, $year));
        $month = (int) $request->query('month');

        return [$year, $month >= 1 && $month <= 12 ? $month : null];
    }

    private function approvedIn(int $year, ?int $month)
    {
        $q = ConventionSubmission::where('eStatus', 'Approved')
            ->whereYear('dEventStartDate', '<=', $year)
            ->whereYear('dEventEndDate', '>=', $year);
        if ($month) {
            $q->where('dEventStartDate', '<=', Carbon::create($year, $month, 1)->endOfMonth())
                ->where('dEventEndDate', '>=', Carbon::create($year, $month, 1)->startOfMonth());
        }

        return $q;
    }

    private function card(ConventionSubmission $c): array
    {
        $today = now(self::TZ)->startOfDay();
        $start = Carbon::parse($c->dEventStartDate)->startOfDay();
        $end = Carbon::parse($c->dEventEndDate)->startOfDay();
        $status = match (true) {
            $today->gt($end) => 'expired',
            $today->eq($start) => 'today',
            $today->between($start, $end) => 'live',
            $today->lt($start) && $today->diffInDays($start) <= 7 => 'soon',
            default => 'upcoming',
        };

        return [
            'id' => $c->iConventionSubmissionId,
            'slug' => Str::slug($c->vEventName),
            'name' => $c->vEventName,
            'city' => $c->vCity,
            'state' => $c->vState,
            'status' => $status,
            'bannerUrl' => $c->vEventBanner ? $this->fileUrl('storage/'.$c->vEventBanner) : null,
            'startDate' => $this->day($c->dEventStartDate),
            'endDate' => $this->day($c->dEventEndDate),
        ];
    }

    private function http(?string $url): ?string
    {
        $url = trim((string) $url);

        return preg_match('#^https?://#i', $url) ? $url : ($url !== '' && ! preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) ? 'https://'.ltrim($url, '/') : null);
    }
}
