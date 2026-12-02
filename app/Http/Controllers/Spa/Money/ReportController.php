<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Money;

use App\Domain\Money\Actions\ClearCardReimbursements;
use App\Domain\Money\DTOs\PaymentFilters;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Mail\Report1099Mail;
use App\Domain\Money\Services\ArtistSettings;
use App\Domain\Money\Services\Earnings1099;
use App\Domain\Money\Services\MoneyDocuments;
use App\Domain\Money\Services\PaymentReports;
use App\Domain\Money\Support\MoneyContext;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Money\PaymentFiltersRequest;
use App\Http\Requests\Spa\Money\Report1099Request;
use App\Models\PaymentModel;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/** Printable payment / CC-due reports and the 1099 report (screen, PDFs, email, clear CC). */
final class ReportController extends SpaController
{
    public function __construct(
        private readonly Earnings1099 $earnings,
        private readonly MoneyContext $ctx,
    ) {}

    public function payments(PaymentFiltersRequest $request, PaymentReports $reports): JsonResponse
    {
        return response()->json($reports->payments($request->filters('all')));
    }

    public function ccDue(PaymentFiltersRequest $request, PaymentReports $reports): JsonResponse
    {
        return response()->json($reports->ccDue($request->filters('all')));
    }

    public function index1099(Report1099Request $request, PaymentReports $reports): JsonResponse
    {
        $years = $this->earnings->years();
        $year = (int) ($request->validated('year') ?? $years[0]);
        $artistId = $this->artistParam($request);
        ['rows' => $rows, 'totals' => $totals] = $this->earnings->for($year, $artistId);

        return response()->json([
            'year' => $year,
            'years' => $years,
            'rows' => $rows,
            'totals' => $totals,
            'artist' => $reports->header(new PaymentFilters(artistId: $artistId)),
            'pending' => collect($rows)->contains(fn (array $r) => $r['pending']),
        ]);
    }

    public function summaryPdf(Report1099Request $request, MoneyDocuments $docs): Response
    {
        $year = $this->year($request);
        ['rows' => $rows, 'totals' => $totals] = $this->earnings->for($year, $this->artistParam($request));

        return $this->pdf($docs->summary1099($year, $rows, $totals), "1099_Report_{$year}.pdf");
    }

    public function artistPdf(Report1099Request $request, int $artistId, MoneyDocuments $docs): Response
    {
        $ids = $this->ctx->artistIds($artistId);
        if (! $this->ctx->allows($artistId) || $ids === null || ! $ids->contains($artistId)) {
            throw MoneyFailure::notFound('Artist');
        }
        $year = $this->year($request);
        ['rows' => $rows, 'details' => $details] = $this->earnings->for($year, $artistId);
        $row = $rows[0] ?? $this->earnings->emptyRow($artistId);

        return $this->pdf($docs->detail1099($year, $row, $details[$artistId] ?? []), 'Earnings_Report_'.preg_replace('/\s+/', '_', (string) $row['artistName'])."_{$year}.pdf");
    }

    public function email(Report1099Request $request, MoneyDocuments $docs, Mailer $mailer, ArtistSettings $settings): JsonResponse
    {
        $year = (int) $request->validated('year');
        ['rows' => $rows, 'totals' => $totals, 'details' => $details] = $this->earnings->for($year, $this->artistParam($request));
        $me = (int) $this->user()?->id;
        $ids = $this->ctx->artistIds($this->artistParam($request));
        $single = $ids !== null && $ids->count() === 1 ? (int) $ids->first() : $me;
        $detailRow = collect($rows)->firstWhere('artistId', $single) ?? ($rows[0] ?? null);
        $attachments = [["1099_Summary_{$year}.pdf", $docs->summary1099($year, $rows, $totals)]];
        if ($detailRow) {
            $attachments[] = ['1099_Detailed_'.preg_replace('/\s+/', '_', (string) $detailRow['artistName'])."_{$year}.pdf", $docs->detail1099($year, $detailRow, $details[$detailRow['artistId']] ?? [])];
        }
        $shopName = $this->ctx->isArtist() ? $settings->for($me)?->shopName : null;
        $mailer->to((string) $request->validated('email'))->send(new Report1099Mail($year, $shopName, $rows, $attachments));

        return $this->ok(['message' => '1099 reports emailed to '.$request->validated('email').'.']);
    }

    /** Clear every pending card reimbursement in the 1099 view (year + artist filter). */
    public function clearCc(Report1099Request $request, ClearCardReimbursements $action): JsonResponse
    {
        ['rows' => $rows] = $this->earnings->for((int) $request->validated('year'), $this->artistParam($request));
        $ids = collect($rows)->flatMap(fn (array $r) => $r['paymentIds'])->all();
        if ($ids === []) {
            throw MoneyFailure::notFound('Payments');
        }
        $n = $action->handle($this->ctx->scope(PaymentModel::query()->whereIn('id', $ids))->get());

        return $this->ok(['cleared' => $n, 'message' => $n ? "{$n} payment".($n === 1 ? '' : 's').' reimbursed.' : 'All card reimbursements were already cleared.']);
    }

    private function artistParam(Report1099Request $request): ?int
    {
        $id = $request->validated('artistId');

        return $id ? (int) $id : null;
    }

    private function year(Report1099Request $request): int
    {
        return (int) ($request->validated('year') ?? now('America/Los_Angeles')->year);
    }

    private function pdf(string $bytes, string $name): Response
    {
        return response($bytes, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename=\"{$name}\""]);
    }
}
