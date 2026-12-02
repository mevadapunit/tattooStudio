<?php

declare(strict_types=1);

namespace App\Domain\Money\Actions;

use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Services\ArtistSettings;
use App\Domain\Money\Services\PaymentMath;
use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Money;
use App\Models\PaymentModel;

/**
 * Settles every card entry (and the card tip fee) on the given payments. Only card entries change
 * (legacy also flipped cash entries and never touched tip fees). Returns how many changed.
 */
final class ClearCardReimbursements
{
    public function __construct(
        private readonly ArtistSettings $settings,
        private readonly PaymentMath $math,
        private readonly DepositLog $logs,
    ) {}

    /** @param iterable<PaymentModel> $payments */
    public function handle(iterable $payments): int
    {
        $cleared = 0;
        foreach ($payments as $p) {
            $entries = $this->logs->read($p);
            $pending = false;
            foreach ($entries as $e) {
                if (PaymentMethod::isCard($e->method) && ! $e->reimbursed && ! $e->synthetic) {
                    $pending = true;
                }
            }
            $tipPending = (int) $p->tip_reimbursed !== 1 && (Money::num($p->tip_cc_fees) > 0 || (Money::num($p->tips) > 0 && PaymentMethod::isCard($p->tip_payment_method)));
            if (! $pending && ! $tipPending) {
                continue;
            }
            foreach ($entries as $e) {
                if (PaymentMethod::isCard($e->method)) {
                    $e->reimbursed = true;
                }
            }
            if ($pending) {
                $p->deposit_log = $this->logs->write($entries);
                $p->fees = $this->math->totals($entries, Money::num($p->price), $this->settings->fees($p->artist_id ? (int) $p->artist_id : null))->fees;
            }
            if ($tipPending) {
                $p->tip_reimbursed = 1;
            }
            $p->save();
            $cleared++;
        }

        return $cleared;
    }
}
