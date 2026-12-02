<?php

declare(strict_types=1);

namespace App\Domain\Money\Actions;

use App\Domain\Bookings\Services\ReviewRequests;
use App\Domain\Money\DTOs\InstallmentInput;
use App\Domain\Money\DTOs\LogEntry;
use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Services\ArtistSettings;
use App\Domain\Money\Services\PaymentMath;
use App\Domain\Money\Services\ReceiptMailer;
use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Money;
use App\Domain\Money\Support\ShopClock;
use App\Models\PaymentModel;

/** Adds a collection to a payment, recomputes the stored totals and emails the receipt. */
final class AddInstallment
{
    public function __construct(
        private readonly ArtistSettings $settings,
        private readonly PaymentMath $math,
        private readonly DepositLog $logs,
        private readonly ReceiptMailer $mailer,
        private readonly ReviewRequests $reviews,
        private readonly ShopClock $clock,
    ) {}

    /** @return array{receipt: string, message: string, due: float} */
    public function handle(PaymentModel $p, InstallmentInput $in): array
    {
        if (! $p->artist_id) {
            throw MoneyFailure::badRequest('This payment has no artist.');
        }
        $s = $this->settings->fees((int) $p->artist_id);
        $price = Money::num($p->price);
        $due = Money::round(max($price - Money::num($p->deposit_total), 0));
        if ($due <= 0) {
            throw MoneyFailure::badRequest('This payment is already paid in full.');
        }
        if ($in->amount > $due) {
            throw MoneyFailure::invalid("The amount can't be more than the balance due ($".number_format($due, 2).').', ['amount' => 'At most $'.number_format($due, 2)]);
        }
        $method = PaymentMethod::key($in->method);
        $tipMethod = $in->tips > 0 && $in->tipMethod ? PaymentMethod::key($in->tipMethod) : null;
        $tipCcFee = $tipMethod && PaymentMethod::isCard($tipMethod) ? $this->math->ccFee($in->tips, $s) : 0.0;

        // A legacy payment without a log keeps its old total as a settled opening entry.
        $entries = array_map(function (LogEntry $e): LogEntry {
            if ($e->synthetic) {
                $e->synthetic = false;
                $e->index = 0;
                $e->label = 'Opening balance';
            }

            return $e;
        }, $this->logs->read($p));
        $entries[] = new LogEntry(count($entries), $this->clock->stamp(), $in->amount, $method, ! PaymentMethod::isCard($method), $in->tips, $tipMethod, $tipCcFee);
        $totals = $this->math->totals($entries, $price, $s);

        $p->forceFill($totals->columns() + [
            'deposit_log' => $this->logs->write($entries),
            'tips' => Money::round(Money::num($p->tips) + $in->tips),
            'tip_cc_fees' => Money::round(Money::num($p->tip_cc_fees) + $tipCcFee),
        ]);
        if ($tipMethod) {
            $p->tip_payment_method = $tipMethod;
        }
        // payments.date is the job date and is not moved; the entry carries its own date.
        $p->save();

        $receipt = $in->sendReceipt ? $this->mailer->receipt((int) $p->id, ['amount' => $in->amount, 'method' => $method, 'tips' => $in->tips]) : 'skipped';
        $this->reviews->forPayment($p->fresh());

        return [
            'receipt' => $receipt,
            'due' => $totals->totalDue,
            'message' => $totals->totalDue <= 0 ? 'Installment added — this payment is now paid in full.' : 'Installment added. $'.number_format($totals->totalDue, 2).' still due.',
        ];
    }
}
