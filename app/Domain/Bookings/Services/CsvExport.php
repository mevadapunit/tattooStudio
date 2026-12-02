<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Streams a list as a CSV download (Excel-friendly UTF-8 with BOM; formula-like cells neutralised). */
final class CsvExport
{
    /**
     * @param  array<string, string>  $columns  key => header
     * @param  iterable<array<string, mixed>>  $rows
     */
    public function download(string $filename, array $columns, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $rows): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_values($columns));
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn (string $key) => $this->cell($row[$key] ?? ''), array_keys($columns)));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function cell(mixed $value): string
    {
        $s = is_bool($value) ? ($value ? 'Yes' : 'No') : (string) ($value ?? '');

        return preg_match('/^[=+\-@\t\r]/', $s) ? "'{$s}" : $s;
    }
}
