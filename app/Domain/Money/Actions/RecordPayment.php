<?php

declare(strict_types=1);

namespace App\Domain\Money\Actions;

use App\Domain\Bookings\Services\ReviewRequests;
use App\Domain\Money\DTOs\LogEntry;
use App\Domain\Money\DTOs\PaymentInput;
use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Services\AppointmentPayments;
use App\Domain\Money\Services\ArtistSettings;
use App\Domain\Money\Services\CustomerDirectory;
use App\Domain\Money\Services\PaymentMath;
use App\Domain\Money\Services\ReceiptMailer;
use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Money;
use App\Domain\Money\Support\MoneyContext;
use App\Domain\Money\Support\ShopClock;
use App\Models\Appointment;
use App\Models\BodyPlacementMapping;
use App\Models\Notification;
use App\Models\PaymentModel;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Walk-in payment or "Make payment" for an appointment (one code path). A walk-in is linked to
 * its walk-in quote + appointment like the Blade flow; the paying customer becomes a customer of
 * the artist; the receipt goes out and a same-day paid-in-full walk-in asks for a review.
 */
final class RecordPayment
{
    public function __construct(
        private readonly MoneyContext $ctx,
        private readonly AppointmentPayments $appointments,
        private readonly ArtistSettings $settings,
        private readonly PaymentMath $math,
        private readonly DepositLog $logs,
        private readonly CustomerDirectory $customers,
        private readonly ReceiptMailer $mailer,
        private readonly ReviewRequests $reviews,
        private readonly ShopClock $clock,
    ) {}

    /** @return array{id: int, receipt: string, message: string} */
    public function handle(PaymentInput $in): array
    {
        $appt = null;
        $customerId = $in->customerId;
        if ($in->appointmentId) {
            $appt = $this->appointments->load((string) $in->appointmentId);
            $a = $appt->appointment;
            if (! $a->artist_id || ! $a->user_id) {
                throw MoneyFailure::badRequest('This appointment has no artist or customer.');
            }
            if ($this->appointments->isClosed($a)) {
                throw MoneyFailure::badRequest("This appointment is closed and can't take a payment.");
            }
            if (PaymentModel::query()->where('appointment_id', $a->id)->exists()) {
                throw MoneyFailure::conflict('This appointment already has a payment. Add an installment to it instead.');
            }
            $artistId = (int) $a->artist_id;
            $customerId = (int) $a->user_id;
        } else {
            $artistId = $this->ctx->actingArtistId($in->artistId) ?? throw MoneyFailure::invalid('Choose an artist.', ['artistId' => 'Choose an artist']);
        }

        $customer = User::query()->whereKey($customerId)->where('type', 'customer')->first(['id', 'name', 'email'])
            ?? throw MoneyFailure::invalid('Choose a customer.', ['customerId' => 'Choose a customer']);

        $s = $this->settings->fees($artistId);
        $depositPaid = $appt?->depositPaid ?? 0.0;
        if (Money::round($depositPaid + $in->amount) > $in->price) {
            $dep = $depositPaid > 0 ? 'deposit $'.number_format($depositPaid, 2).' + ' : '';
            throw MoneyFailure::invalid("Total paid ({$dep}$".number_format($in->amount, 2).") can't be more than the price ($".number_format($in->price, 2).').', ['amount' => "Paid can't be more than the price"]);
        }
        $method = PaymentMethod::key($in->method);
        $tipMethod = $in->tips > 0 && $in->tipMethod ? PaymentMethod::key($in->tipMethod) : null;
        $tipCcFee = $tipMethod && PaymentMethod::isCard($tipMethod) ? $this->math->ccFee($in->tips, $s) : 0.0;
        $now = $this->clock->stamp();

        $entries = [];
        if ($depositPaid > 0) {
            $depMethod = $appt?->appointment->payment_method ? PaymentMethod::key((string) $appt->appointment->payment_method) : 'deposit';
            $entries[] = new LogEntry(0, $now, $depositPaid, $depMethod, ! PaymentMethod::isCard($depMethod), label: 'Deposit');
        }
        if ($in->amount > 0 || $in->tips > 0) {
            $entries[] = new LogEntry(count($entries), $now, $in->amount, $method, ! PaymentMethod::isCard($method), $in->tips, $tipMethod, $tipCcFee);
        }
        $totals = $this->math->totals($entries, $in->price, $s);
        $actor = $this->ctx->user();

        $payment = DB::transaction(function () use ($in, $appt, $artistId, $customer, $method, $tipMethod, $tipCcFee, $entries, $totals, $actor): PaymentModel {
            $p = new PaymentModel;
            $p->forceFill([
                'user_id' => $actor?->id,
                'customer_id' => $customer->id,
                'artist_id' => $artistId,
                'appointment_id' => $appt?->appointment->id,
                'quote_id' => $appt?->appointment->quote_id,
                'customers_name' => $customer->name,
                'design' => $in->design,
                'placement' => $in->placementId ? (string) $in->placementId : null,
                'price' => $in->price,
                'tips' => $in->tips,
                'tip_payment_method' => $tipMethod,
                'tip_reimbursed' => 0,
                'tip_cc_fees' => $tipCcFee,
                'bill_image' => '',
                'isarchive' => 0,
                'date' => $in->date ?? $this->clock->today(),
                'deposit_log' => $this->logs->write($entries),
                'notes' => $in->notes,
            ] + $totals->columns());
            if ($p->payment_method === '') {
                $p->payment_method = $method;
            }
            $p->save();

            if (! $appt) {
                $this->linkWalkIn($p, $in, $artistId, (int) $customer->id, $method);
            }
            $this->customers->convert($artistId, (int) $customer->id);

            return $p;
        });

        $receipt = $in->sendReceipt ? $this->mailer->receipt((int) $payment->id) : 'skipped';
        $this->reviews->forPayment($payment->fresh());
        if ($actor && (int) $actor->id !== $artistId) {
            Notification::query()->create([
                'receiver_id' => $artistId,
                'sender_id' => $actor->id,
                'title' => 'Payment recorded',
                'message' => "{$customer->name} · $".number_format($in->price, 2)." ({$in->design})",
                'eRead' => 0,
            ]);
        }

        return [
            'id' => (int) $payment->id,
            'receipt' => $receipt,
            'message' => $receipt === ReceiptMailer::QUEUED ? 'Payment saved and the receipt was emailed to the customer.' : 'Payment saved.',
        ];
    }

    /** Link (or create) the walk-in quote + appointment for this payment, as the legacy flow did. */
    private function linkWalkIn(PaymentModel $p, PaymentInput $in, int $artistId, int $customerId, string $method): void
    {
        $bodyValue = $in->placementId ? BodyPlacementMapping::query()->where('placement_id', $in->placementId)->value('body_placement_value') : null;
        $latest = Quote::query()->where('user_id', $customerId)->where('artist_id', $artistId)->where('quote_type', 1)->latest('id')->first();
        $apptFields = [
            'design_name' => $in->design,
            'total_quote' => $in->price,
            'deposit_amount' => $p->deposit_total,
            'deposit_required' => $p->deposit_total > 0 ? 'Yes' : 'No',
            'notes' => $in->notes,
        ];
        $appointmentId = null;
        if ($latest && (int) $latest->is_consent_used === 0 && (string) $latest->link_send_status === '2') {
            $latest->forceFill(['design_name' => $in->design, 'provide_price' => $in->price, 'discounted_price' => $in->price, 'front_back_view' => $latest->front_back_view ?: $bodyValue, 'is_consent_used' => 1])->save();
            $quoteId = (int) $latest->id;
            $existing = Appointment::query()->where('quote_id', $quoteId)->first();
            if ($existing) {
                $existing->forceFill($apptFields)->save();
                $appointmentId = (int) $existing->id;
            }
        } else {
            $quote = new Quote;
            $quote->forceFill([
                'booking_identifier' => Str::random(12),
                'artist_id' => $artistId,
                'user_id' => $customerId,
                'quote_type' => 1,
                'design_name' => $in->design,
                'provide_price' => $in->price,
                'discounted_price' => $in->price,
                'front_back_view' => $bodyValue,
                'placement' => $in->placementId ? (string) $in->placementId : null,
                'link_send_status' => '0',
                'is_consent_used' => 0,
            ])->save();
            $quoteId = (int) $quote->id;
        }
        if (! $appointmentId) {
            $a = new Appointment;
            $a->forceFill($apptFields + [
                'artist_id' => $artistId,
                'user_id' => $customerId,
                'quote_id' => $quoteId,
                'appointment_identifier' => Str::random(12),
                'appointment_status' => 'BOOKED_NO_DEPOSIT',
                'payment_method' => $method,
            ])->save();
            $appointmentId = (int) $a->id;
        }
        $p->forceFill(['quote_id' => $quoteId, 'appointment_id' => $appointmentId])->save();
    }
}
