<?php

declare(strict_types=1);

namespace App\Domain\Money\Actions;

use App\Domain\Money\DTOs\LogEntry;
use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Services\ArtistSettings;
use App\Domain\Money\Services\PaymentMath;
use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Money;
use App\Models\PaymentModel;

/** Delete one log entry, or flip a card entry's "reimbursed" flag; totals follow. */
final class ChangeInstallment
{
    public function __construct(
        private readonly ArtistSettings $settings,
        private readonly PaymentMath $math,
        private readonly DepositLog $logs,
    ) {}

    public function delete(PaymentModel $p, int $index): string
    {
        $entries = $this->logs->read($p);
        $entry = $this->entry($entries, $index);
        $rest = DepositLog::reindex(array_values(array_filter($entries, fn (LogEntry $e): bool => $e->index !== $entry->index && ! $e->synthetic)));
        $totals = $this->math->totals($rest, Money::num($p->price), $this->settings->fees((int) $p->artist_id));
        $p->forceFill($totals->columns() + [
            'deposit_log' => $this->logs->write($rest),
            // The entry's tips leave with it (legacy kept them).
            'tips' => Money::round(max(Money::num($p->tips) - $entry->tips, 0)),
            'tip_cc_fees' => Money::round(max(Money::num($p->tip_cc_fees) - $entry->tipCcFee, 0)),
        ]);
        if ($totals->totalDue > 0) {
            $p->isarchive = 0;
        }
        $p->save();

        return 'Installment deleted and totals updated.';
    }

    public function reimburse(PaymentModel $p, int $index, bool $reimbursed): string
    {
        $entries = $this->logs->read($p);
        $entry = $this->entry($entries, $index);
        if (! PaymentMethod::isCard($entry->method)) {
            throw MoneyFailure::badRequest('Only card payments are reimbursed.');
        }
        $entry->reimbursed = $reimbursed;
        $totals = $this->math->totals($entries, Money::num($p->price), $this->settings->fees((int) $p->artist_id));
        $p->forceFill(['deposit_log' => $this->logs->write($entries), 'fees' => $totals->fees])->save();

        return $reimbursed ? 'Marked as reimbursed.' : 'Marked as not reimbursed.';
    }

    /** @param list<LogEntry> $entries */
    private function entry(array $entries, int $index): LogEntry
    {
        foreach ($entries as $e) {
            if ($e->index === $index && ! $e->synthetic) {
                return $e;
            }
        }
        throw MoneyFailure::notFound('Installment');
    }
}
