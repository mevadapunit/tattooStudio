<?php

declare(strict_types=1);

namespace App\Domain\Money\Actions;

use App\Domain\Bookings\Services\ReviewRequests;
use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Services\ArtistSettings;
use App\Domain\Money\Services\PaymentMath;
use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Money;
use App\Models\PaymentModel;

/** Edit a payment's job details, price and tip. Paid amounts only change through installments. */
final class UpdatePayment
{
    public function __construct(
        private readonly ArtistSettings $settings,
        private readonly PaymentMath $math,
        private readonly DepositLog $logs,
        private readonly ReviewRequests $reviews,
    ) {}

    /** @param array<string, mixed> $v validated input */
    public function handle(PaymentModel $p, array $v): void
    {
        if (! $p->artist_id) {
            throw MoneyFailure::badRequest('This payment has no artist.');
        }
        $s = $this->settings->fees((int) $p->artist_id);
        $price = (float) $v['price'];
        $tips = (float) ($v['tips'] ?? 0);
        $entries = $this->logs->read($p);
        $legacy = collect($entries)->contains(fn ($e) => $e->synthetic);
        $totals = $this->math->totals($entries, $price, $s);
        $paidNow = $legacy ? Money::num($p->deposit_total) : $totals->depositTotal;
        if ($paidNow > $price) {
            throw MoneyFailure::invalid("The price can't be lower than what has already been paid.", ['price' => 'At least $'.number_format($paidNow, 2)]);
        }
        $tipMethod = $tips > 0 && ! empty($v['tipMethod']) ? PaymentMethod::key((string) $v['tipMethod']) : null;
        $oldTipMethod = $p->tip_payment_method ? PaymentMethod::key((string) $p->tip_payment_method) : null;
        $tipsChanged = abs($tips - Money::num($p->tips)) > 0.001 || $tipMethod !== $oldTipMethod;

        $p->forceFill([
            'design' => trim((string) $v['design']),
            'placement' => ! empty($v['placementId']) ? (string) $v['placementId'] : null,
            'price' => $price,
            'tips' => $tips,
            'tip_payment_method' => $tipMethod,
            'tip_cc_fees' => $tipsChanged ? ($tipMethod && PaymentMethod::isCard($tipMethod) ? $this->math->ccFee($tips, $s) : 0.0) : Money::num($p->tip_cc_fees),
            'tip_reimbursed' => array_key_exists('tipReimbursed', $v) && $v['tipReimbursed'] !== null ? (int) (bool) $v['tipReimbursed'] : (int) $p->tip_reimbursed,
            'date' => $v['date'],
            'notes' => isset($v['notes']) && trim((string) $v['notes']) !== '' ? trim((string) $v['notes']) : null,
        ]);
        if ($legacy) {
            $p->total_due = Money::round(max($price - Money::num($p->deposit_total), 0));
        } else {
            $cols = $totals->columns();
            unset($cols['payment_method']);
            $p->forceFill($cols);
        }
        $p->save();
        $this->reviews->forPayment($p->fresh());
    }
}
