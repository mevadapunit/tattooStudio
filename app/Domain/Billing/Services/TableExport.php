<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Billing\DTOs\ExportColumn;
use App\Domain\Billing\DTOs\ExportSpec;
use App\Domain\Billing\Support\ArraySheet;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Table exports for the export dialog: `format=preview` (JSON with columns and the first rows),
 * `xlsx`, `csv` or `pdf`, limited to the chosen `columns`. Money columns get a totals row.
 */
final class TableExport
{
    public const FORMATS = ['preview', 'xlsx', 'csv', 'pdf'];

    private const PREVIEW_ROWS = 8;

    /** @param list<string>|null $only Column keys chosen in the dialog (null = all). */
    public function send(ExportSpec $spec, string $format, ?array $only = null): Response
    {
        $columns = $this->columns($spec->columns, $only);
        $rows = [];
        foreach ($spec->rows as $row) {
            $rows[] = array_map(static fn (ExportColumn $c): mixed => ($c->value)($row), $columns);
        }
        $totals = $this->totals($columns, $rows);

        return match ($format) {
            'preview' => $this->preview($spec, $columns, $rows, $totals),
            'csv' => $this->csv($spec, $columns, $rows, $totals),
            'pdf' => $this->pdf($spec, $columns, $rows, $totals),
            default => Excel::download(new ArraySheet(array_map(static fn (ExportColumn $c): string => $c->header, $columns), $totals ? [...$rows, $totals] : $rows, $spec->title), $spec->filename.'.xlsx'),
        };
    }

    /**
     * @param  list<ExportColumn>  $all
     * @param  list<string>|null  $only
     * @return list<ExportColumn>
     */
    private function columns(array $all, ?array $only): array
    {
        if (! $only) {
            return $all;
        }
        $picked = array_values(array_filter($all, static fn (ExportColumn $c): bool => in_array($c->key, $only, true)));

        return $picked ?: $all;
    }

    /**
     * @param  list<ExportColumn>  $columns
     * @param  list<list<mixed>>  $rows
     * @return list<mixed>|null
     */
    private function totals(array $columns, array $rows): ?array
    {
        if (! array_filter($columns, static fn (ExportColumn $c): bool => $c->total)) {
            return null;
        }
        $out = [];
        $labelled = false;
        foreach ($columns as $i => $c) {
            if ($c->total) {
                $out[] = round(array_sum(array_map(static fn (array $r): float => (float) ($r[$i] ?? 0), $rows)), 2);
            } elseif (! $labelled) {
                $out[] = 'Total';
                $labelled = true;
            } else {
                $out[] = '';
            }
        }

        return $out;
    }

    private function text(ExportColumn $c, mixed $v): string
    {
        if ($v === null || $v === '') {
            return '';
        }

        return $c->money && is_numeric($v) ? '$'.number_format((float) $v, 2) : (string) $v;
    }

    /**
     * @param  list<ExportColumn>  $columns
     * @param  list<list<mixed>>  $rows
     * @param  list<mixed>|null  $totals
     */
    private function preview(ExportSpec $spec, array $columns, array $rows, ?array $totals): JsonResponse
    {
        $fmt = fn (array $r): array => array_combine(array_map(static fn (ExportColumn $c): string => $c->key, $columns), array_map(fn (ExportColumn $c, mixed $v): string => $this->text($c, $v), $columns, $r));

        return response()->json([
            'title' => $spec->title,
            'subtitle' => $spec->subtitle,
            'filename' => $spec->filename,
            'total' => count($rows),
            'columns' => array_map(static fn (ExportColumn $c): array => ['key' => $c->key, 'header' => $c->header, 'money' => $c->money, 'align' => $c->money ? 'right' : 'left', 'width' => $c->width], $spec->columns),
            'rows' => array_map($fmt, array_slice($rows, 0, self::PREVIEW_ROWS)),
            'totals' => $totals ? $fmt($totals) : null,
        ]);
    }

    /**
     * @param  list<ExportColumn>  $columns
     * @param  list<list<mixed>>  $rows
     * @param  list<mixed>|null  $totals
     */
    private function csv(ExportSpec $spec, array $columns, array $rows, ?array $totals): Response
    {
        return response()->streamDownload(function () use ($columns, $rows, $totals): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(static fn (ExportColumn $c): string => $c->header, $columns));
            foreach ($totals ? [...$rows, $totals] : $rows as $r) {
                fputcsv($out, array_map(fn (mixed $v): string => $this->safe($v), $r));
            }
            fclose($out);
        }, $spec->filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /** Neutralise spreadsheet formulas in text cells. */
    private function safe(mixed $v): string
    {
        $s = (string) ($v ?? '');

        return ! is_numeric($s) && $s !== '' && in_array($s[0], ['=', '+', '-', '@'], true) ? "'".$s : $s;
    }

    /**
     * @param  list<ExportColumn>  $columns
     * @param  list<list<mixed>>  $rows
     * @param  list<mixed>|null  $totals
     */
    private function pdf(ExportSpec $spec, array $columns, array $rows, ?array $totals): Response
    {
        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $head = implode('', array_map(static fn (ExportColumn $c): string => '<th style="text-align:'.($c->money ? 'right' : 'left').'">'.$e($c->header).'</th>', $columns));
        $line = fn (array $r, bool $bold = false): string => '<tr'.($bold ? ' style="font-weight:bold;border-top:1px solid #999"' : '').'>'.implode('', array_map(fn (ExportColumn $c, mixed $v): string => '<td style="text-align:'.($c->money ? 'right' : 'left').'">'.$e($this->text($c, $v)).'</td>', $columns, $r)).'</tr>';
        $body = implode('', array_map(fn (array $r): string => $line($r), $rows)).($totals ? $line($totals, true) : '');
        $html = '<html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:9px;color:#111}h1{font-size:15px;margin:0}p{color:#666;margin:2px 0 10px}table{width:100%;border-collapse:collapse}th{background:#f3f4f6;font-size:8px;text-transform:uppercase;padding:5px}td{padding:4px 5px;border-bottom:1px solid #eee}</style></head><body>'
            .'<h1>'.$e($spec->title).'</h1><p>'.$e($spec->subtitle ?? '').' · '.count($rows).' rows</p><table><thead><tr>'.$head.'</tr></thead><tbody>'.$body.'</tbody></table></body></html>';

        return Pdf::loadHTML($html)->setPaper('a4', count($columns) > 7 ? 'landscape' : 'portrait')->download($spec->filename.'.pdf');
    }
}
