<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\DTOs\FeeSettings;
use App\Domain\Money\DTOs\LogEntry;
use App\Domain\Money\DTOs\LogTotals;
use App\Domain\Money\DTOs\PaymentFigures;
use App\Domain\Money\Enums\CcFeeMode;
use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Money;
use App\Models\PaymentModel;

/**
 * The money maths (single source of truth): card fees, the shop/artist split, and every figure
 * derived from a payment's log. Same arithmetic as tattoome-next's shared `ccFee` / `derive`.
 */
final class PaymentMath
{
    public function __construct(private readonly DepositLog $logs) {}

    /** The card processing fee the artist bears on an amount charged to a card. */
    public function ccFee(float $amount, FeeSettings $s): float
    {
        if ($amount <= 0) {
            return 0.0;
        }
        $pct = $s->ccFeesPercentage / 100;

        return match ($s->ccFees) {
            CcFeeMode::Shared => Money::round($amount * $pct * ($s->shopPercentage / 100)),
            CcFeeMode::ArtistPays => Money::round($amount * $pct),
            default => 0.0,
        };
    }

    /** @return array{shop: float, artist: float} tips excluded (they go 100% to the artist) */
    public function split(float $collected, float $shopPercentage): array
    {
        $shop = Money::round($collected * $shopPercentage / 100);

        return ['shop' => $shop, 'artist' => Money::round($collected - $shop)];
    }

    public function derive(PaymentModel $p, FeeSettings $s): PaymentFigures
    {
        $log = $this->logs->read($p);
        $price = Money::num($p->price);
        $paid = Money::num($p->deposit_total);
        $tips = Money::num($p->tips);
        $sum = fn (callable $keep): float => Money::round(array_sum(array_map(fn (LogEntry $e): float => $e->amount, array_filter($log, $keep))));
        $cardGross = $sum(fn (LogEntry $e): bool => PaymentMethod::isCard($e->method));
        $nonCardGross = $sum(fn (LogEntry $e): bool => ! PaymentMethod::isCard($e->method));
        $pendingCard = $sum(fn (LogEntry $e): bool => PaymentMethod::isCard($e->method) && ! $e->reimbursed);
        $tipReimbursed = (int) $p->tip_reimbursed === 1;
        $tipCcFees = Money::num($p->tip_cc_fees);
        $tipFeePending = $tipReimbursed ? 0.0 : $tipCcFees;
        // A card tip is money the shop collected for the artist: pending until reimbursed even when
        // the shop absorbs card fees, or the CC-due report would leave it out.
        $cardTipPending = ! $tipReimbursed && $tips > 0 && PaymentMethod::isCard($p->tip_payment_method);

        // Stored $ shares keep the shop % in force when the money came in; legacy rows whose shares
        // don't add up to what was collected are re-split with the current percentage.
        $shop = Money::num($p->shop_percentage);
        $artist = Money::num($p->artist_percentage);
        if (abs($shop + $artist - $paid) > 0.01) {
            ['shop' => $shop, 'artist' => $artist] = $this->split($paid, $s->shopPercentage);
        }
        $ccTotal = $this->ccFee($cardGross, $s);
        $ccPending = $this->ccFee($pendingCard, $s);

        return new PaymentFigures(
            log: $log,
            price: $price,
            paid: $paid,
            due: Money::round(max($price - $paid, 0)),
            tips: $tips,
            cardGross: $cardGross,
            nonCardGross: $nonCardGross,
            pendingCard: $pendingCard,
            ccFeesTotal: $ccTotal,
            ccFeesPending: $ccPending,
            tipCcFees: $tipCcFees,
            tipFeePending: $tipFeePending,
            shopAmount: $shop,
            artistAmount: $artist,
            artistNet: Money::round($artist + $tips - $ccTotal - $tipCcFees),
            dueArtist: Money::round($artist + $tips - $ccPending - $tipFeePending),
            cardTipPending: $cardTipPending,
            hasPendingCard: $pendingCard > 0 || $tipFeePending > 0 || $cardTipPending,
        );
    }

    /**
     * Stored totals recomputed from the log after any change. Tips are adjusted by the caller
     * (legacy rows hold tips that aren't in the log, so they can't be summed from scratch).
     *
     * @param  list<LogEntry>  $entries
     */
    public function totals(array $entries, float $price, FeeSettings $s): LogTotals
    {
        $real = array_values(array_filter($entries, fn (LogEntry $e): bool => ! $e->synthetic));
        $paid = Money::round(array_sum(array_map(fn (LogEntry $e): float => $e->amount, $real)));
        $split = $this->split($paid, $s->shopPercentage);
        $pendingCard = array_sum(array_map(fn (LogEntry $e): float => PaymentMethod::isCard($e->method) && ! $e->reimbursed ? $e->amount : 0.0, $real));

        return new LogTotals(
            depositTotal: $paid,
            totalDue: Money::round(max($price - $paid, 0)),
            shopAmount: $split['shop'],
            artistAmount: $split['artist'],
            fees: $this->ccFee($pendingCard, $s),
            paymentMethods: array_values(array_unique(array_map(fn (LogEntry $e): string => $e->method, $real))),
        );
    }
}
