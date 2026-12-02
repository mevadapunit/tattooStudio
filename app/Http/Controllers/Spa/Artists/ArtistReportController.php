<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Artists;

use App\Domain\Billing\Services\TableExport;
use App\Domain\People\Queries\ArtistReportQuery;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\People\Artists\ArtistReportRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/** Admin › Artist report (tattoome-next /admin/artist-report): list, filter options, Excel / CSV / PDF export. */
final class ArtistReportController extends SpaController
{
    public function __construct(private readonly ArtistReportQuery $report) {}

    public function index(ArtistReportRequest $request): JsonResponse
    {
        return response()->json($this->paginate($this->report->build($request->filters()), $request, ArtistReportQuery::SORT, fn (User $a): array => ArtistReportQuery::row($a), '-createdAt'));
    }

    /** Options for the Sales rep and Tier filters. */
    public function filters(ArtistReportRequest $request): JsonResponse
    {
        return response()->json($this->report->filterOptions());
    }

    /** GET /artist-report/export?format=preview|xlsx|csv|pdf&columns= (same filters as the list). */
    public function export(ArtistReportRequest $request, TableExport $table): Response
    {
        return $table->send($this->report->export($request->filters()), $request->exportFormat(), $request->columns());
    }
}
