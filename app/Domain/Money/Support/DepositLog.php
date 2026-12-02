<?php

declare(strict_types=1);

namespace App\Domain\Money\Support;

use App\Domain\Money\DTOs\LogEntry;
use App\Domain\Money\Enums\PaymentMethod;
use App\Models\PaymentModel;
use Carbon\Carbon;

/**
 * Reads and writes payments.deposit_log. Legacy rows store numbers as strings and reimbursed as
 * 0/1/"0"/"1"; the written shape stays the legacy one so the old readers keep working.
 */
final class DepositLog
{
    /** @return list<LogEntry> */
    public function read(PaymentModel $p): array
    {
        $raw = is_string($p->deposit_log) && $p->deposit_log !== '' ? json_decode($p->deposit_log, true) : [];
        $raw = is_array($raw) ? array_values($raw) : [];
        $day = self::day($p->date);
        $entries = [];
        foreach ($raw as $i => $e) {
            if (! is_array($e)) {
                continue;
            }
            $tipMethod = $e['tip_payment_method'] ?? null;
            $entries[] = new LogEntry(
                index: count($entries),
                date: (string) ($e['date'] ?? $day),
                amount: Money::num($e['amount'] ?? 0),
                method: PaymentMethod::key((string) ($e['method'] ?? 'cash')),
                reimbursed: in_array($e['reimbursed'] ?? 0, [1, '1', true], true),
                tips: Money::num($e['tips'] ?? 0),
                tipMethod: $tipMethod ? PaymentMethod::key((string) $tipMethod) : null,
                tipCcFee: Money::num($e['tip_cc_fees'] ?? 0),
                label: isset($e['label']) && $e['label'] !== '' ? (string) $e['label'] : null,
            );
        }

        // Legacy payment with Paid > 0 but no log: one settled entry so the totals reconcile.
        if ($entries === [] && Money::num($p->deposit_total) > 0) {
            $first = trim(explode(',', (string) $p->payment_method)[0] ?? '');
            $entries[] = new LogEntry(-1, $day, Money::num($p->deposit_total), PaymentMethod::key($first !== '' ? $first : 'cash'), true, synthetic: true);
        }

        return $entries;
    }

    /** @param list<LogEntry> $entries */
    public function write(array $entries): string
    {
        $out = [];
        foreach ($entries as $e) {
            if ($e->synthetic) {
                continue;
            }
            $row = ['date' => $e->date, 'amount' => Money::round($e->amount), 'method' => $e->method, 'reimbursed' => $e->reimbursed ? 1 : 0];
            if ($e->tips > 0) {
                $row += ['tips' => Money::round($e->tips), 'tip_payment_method' => $e->tipMethod, 'tip_cc_fees' => Money::round($e->tipCcFee)];
            }
            if ($e->label) {
                $row['label'] = $e->label;
            }
            $out[] = $row;
        }

        return (string) json_encode($out);
    }

    /** @param list<LogEntry> $entries @return list<LogEntry> */
    public static function reindex(array $entries): array
    {
        return array_values(array_map(function (LogEntry $e, int $i): LogEntry {
            $e->index = $i;

            return $e;
        }, $entries, array_keys(array_values($entries))));
    }

    public static function day(mixed $value): string
    {
        if (! $value) {
            return '';
        }
        try {
            return ($value instanceof Carbon ? $value : Carbon::parse((string) $value))->format('Y-m-d');
        } catch (\Throwable) {
            return '';
        }
    }
}
