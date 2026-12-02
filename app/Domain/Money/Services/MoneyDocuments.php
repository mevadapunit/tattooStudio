<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\Enums\PaymentMethod;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

/** PDFs for the money area (invoice, 1099 summary and detail), rendered from HTML with dompdf. */
final class MoneyDocuments
{
    /** @param array<string, mixed> $v PaymentPresenter::view() */
    public function invoice(array $v): string
    {
        $t = $v['totals'];
        $log = '';
        foreach ($v['log'] as $i => $e) {
            $method = PaymentMethod::labelFor($e['method']);
            $log .= $this->tr([(string) ($i + 1), $this->mdy($e['date']), $e['label'] ? "{$e['label']} · {$method}" : $method, $this->usd($e['amount']), $e['tips'] ? $this->usd($e['tips']) : '—', $e['tipMethod'] ? PaymentMethod::labelFor($e['tipMethod']) : '—'], [3, 4]);
        }
        $artist = $v['artist'] ?? null;
        $summary = [['Price', $this->usd($t['price'])], ['Paid', $this->usd($t['paid'])]];
        if ($t['tips']) {
            $summary[] = ['Tips', $this->usd($t['tips'])];
        }
        if ($t['tipCcFees']) {
            $summary[] = ['Tip card fees', $this->usd($t['tipCcFees'])];
        }
        $summary[] = ['<b>Balance due</b>', '<b>'.$this->usd($t['due']).'</b>'];

        $body = $this->header('Invoice '.$v['invoiceNumber'], $artist ? trim(($artist['shopName'] ? $artist['shopName'].' · ' : '').$artist['name']) : null, [
            'Invoice date '.$this->mdy($v['date']),
            $v['appointment'] ? 'Appointment #'.$v['appointment']['identifier'] : 'Walk-in',
            $v['status'] === 'PAID' ? 'PAID IN FULL' : 'Balance due '.$this->usd($t['due']),
        ])
            .$this->kv([['Billed to', $v['customer']['name']], ['Artist', $artist['name'] ?? null], ['Customer email', $v['customer']['email']], ['Studio address', $artist['address'] ?? null], ['Invoice ID', (string) $v['id']], ['Appointment', $v['appointment'] ? '#'.$v['appointment']['identifier'] : 'Walk-in']])
            .'<h3>Tattoo details</h3>'.$this->table(['Design', 'Placement', 'Price'], $this->tr([$v['design'] ?? '—', $v['placement'] ?? '—', $this->usd($t['price'])], [2]), [2])
            .'<h3>Payment history</h3>'.($log !== '' ? $this->table(['#', 'Date', 'Method', 'Amount', 'Tip', 'Tip method'], $log, [3, 4]) : '<p class="muted">No payments recorded yet.</p>')
            .$this->kv($summary, 'summary')
            .($v['notes'] ? '<h3>Notes</h3><p>'.e($v['notes']).'</p>' : '')
            .'<div class="sign">Artist signature</div><p class="center"><b>Thank you for choosing TattooMe.</b><br><span class="muted">Your aftercare instructions are attached to your receipt email.</span></p>';

        return $this->render('Invoice '.$v['invoiceNumber'], $body);
    }

    /** @param list<array<string, mixed>> $rows @param array<string, mixed> $totals */
    public function summary1099(int $year, array $rows, array $totals): string
    {
        $body = '';
        foreach ($rows as $r) {
            $body .= $this->tr([e($r['artistName']), (string) $r['totalJobs'], $this->usd($r['totalPaid']), $this->usd($r['grossArtist']), $this->usd($r['tips']), $this->usd($r['totalFees']), '<b>'.$this->usd($r['net']).'</b>'], [1, 2, 3, 4, 5, 6], false);
        }
        $body .= $this->tr(['<b>Total</b>', (string) $totals['totalJobs'], $this->usd($totals['totalPaid']), $this->usd($totals['grossArtist']), $this->usd($totals['tips']), $this->usd($totals['totalFees']), '<b>'.$this->usd($totals['net']).'</b>'], [1, 2, 3, 4, 5, 6], false);

        return $this->render("1099 report {$year}", $this->header("1099 earnings report — {$year}", 'Artist earnings for the tax year', ['Generated '.now('America/Los_Angeles')->format('m/d/Y')])
            .$this->table(['Artist', 'Jobs', 'Collected', 'Artist gross', 'Tips', 'Card fees', 'Net'], $body, [1, 2, 3, 4, 5, 6]));
    }

    /** @param array<string, mixed> $row @param list<array<string, mixed>> $details */
    public function detail1099(int $year, array $row, array $details): string
    {
        $body = '';
        foreach ($details as $d) {
            $body .= $this->tr([$this->mdy($d['date']), $d['customer'], $d['design'], $this->usd($d['total']), $this->usd($d['artistShare']), $this->usd($d['tips']), $this->usd($d['ccFees'] + $d['tipCcFees']), $d['methods']], [3, 4, 5, 6]);
        }

        return $this->render("Earnings {$row['artistName']} {$year}", $this->header("Earnings report — {$year}", trim(($row['shopName'] ? $row['shopName'].' · ' : '').$row['artistName']), [$row['artistEmail']])
            .$this->kv([['Jobs', (string) $row['totalJobs']], ['Total collected', $this->usd($row['totalPaid'])], ['Card payments', $this->usd($row['cardGross'])], ['Other payments', $this->usd($row['nonCardGross'])], ['Artist gross (share + tips)', $this->usd($row['grossArtist'])], ['Card fees', $this->usd($row['totalFees'])], ['<b>Net earnings</b>', '<b>'.$this->usd($row['net']).'</b>']], 'summary')
            .'<h3>Jobs</h3>'.($body !== '' ? $this->table(['Date', 'Customer', 'Design', 'Total', 'Artist share', 'Tips', 'Card fees', 'Methods'], $body, [3, 4, 5, 6]) : '<p class="muted">No payments this year.</p>'));
    }

    private function render(string $title, string $body): string
    {
        $css = 'body{font-family:DejaVu Sans,Helvetica,sans-serif;font-size:10px;color:#0d0d0d}h1{font-size:18px;margin:0}h3{font-size:11px;margin:16px 0 6px;text-transform:uppercase;letter-spacing:.04em;color:#52525b}'
            .'.muted{color:#71717a}.center{text-align:center;margin-top:24px}table{width:100%;border-collapse:collapse}th{background:#f4f4f5;text-align:left;padding:5px;font-size:9px}td{padding:5px;border-bottom:1px solid #e4e4e7}'
            .'.r{text-align:right}.head{border-bottom:2px solid #0d0d0d;padding-bottom:8px;margin-bottom:12px}.kv td{border:0;padding:2px 5px}.summary{width:45%;margin-left:55%;margin-top:10px}.sign{margin-top:40px;border-top:1px solid #a1a1aa;width:180px;color:#71717a;font-size:8px;padding-top:3px}';

        return Pdf::loadHTML('<html><head><meta charset="utf-8"><title>'.e($title).'</title><style>'.$css.'</style></head><body>'.$body.'</body></html>')->setPaper('letter')->output();
    }

    /** @param list<string> $lines */
    private function header(string $title, ?string $sub, array $lines): string
    {
        return '<div class="head"><h1>'.e($title).'</h1>'.($sub ? '<div class="muted">'.e($sub).'</div>' : '').'<div>'.implode(' · ', array_map('e', array_filter($lines))).'</div></div>';
    }

    /** @param list<array{0: string, 1: string|null}> $pairs */
    private function kv(array $pairs, string $class = ''): string
    {
        $out = '';
        foreach ($pairs as [$k, $v]) {
            if ($v !== null && $v !== '') {
                $out .= '<tr><td class="muted">'.(str_starts_with($k, '<b>') ? $k : e($k)).'</td><td class="r">'.(str_starts_with($v, '<b>') ? $v : e($v)).'</td></tr>';
            }
        }

        return '<table class="kv '.$class.'">'.$out.'</table>';
    }

    /** @param list<string> $cells @param list<int> $right */
    private function tr(array $cells, array $right = [], bool $escape = true): string
    {
        $out = '';
        foreach ($cells as $i => $c) {
            $out .= '<td'.(in_array($i, $right, true) ? ' class="r"' : '').'>'.($escape ? e($c) : $c).'</td>';
        }

        return "<tr>{$out}</tr>";
    }

    /** @param list<string> $heads @param list<int> $right */
    private function table(array $heads, string $rows, array $right = []): string
    {
        $th = '';
        foreach ($heads as $i => $h) {
            $th .= '<th'.(in_array($i, $right, true) ? ' class="r"' : '').'>'.e($h).'</th>';
        }

        return "<table><thead><tr>{$th}</tr></thead><tbody>{$rows}</tbody></table>";
    }

    private function usd(float|int|null $n): string
    {
        return '$'.number_format((float) $n, 2);
    }

    private function mdy(?string $d): string
    {
        if (! $d) {
            return '—';
        }
        try {
            return Carbon::parse($d)->format('m/d/Y');
        } catch (\Throwable) {
            return $d;
        }
    }
}
