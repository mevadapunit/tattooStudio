<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

use App\Domain\Customer\DTOs\SlotChoice;
use App\Domain\Customer\Enums\AppointmentStatus;
use App\Domain\Customer\Enums\QuoteStatus;
use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Domain\Customer\Queries\CustomerRecords;
use App\Domain\Customer\Services\BookingMailer;
use App\Domain\Customer\Services\QuotePricing;
use App\Domain\Customer\Services\SlotFinder;
use App\Domain\Customer\Support\ShopTime;
use App\Helper\UserHelper;
use App\Models\Appointment;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Book now: own priced quote, no live appointment yet, a real free slot in working hours, travel notice
 * accepted. Deposit owed → BOOKED_DEPOSIT_REQUIRED (time held), otherwise CONFIRMED. Quote →
 * AppointmentBooked. Same emails as the Blade booking flow.
 */
final class BookQuote
{
    public function __construct(
        private readonly SlotFinder $slots,
        private readonly QuotePricing $pricing,
        private readonly BookingMailer $mailer,
        private readonly CustomerRecords $records,
    ) {}

    public function handle(Quote $quote, SlotChoice $slot): Appointment
    {
        $status = QuoteStatus::fromColumn($quote->status);
        if (! $status->isBookable()) {
            throw CustomerRuleViolation::conflict($status === QuoteStatus::Requested ? "The artist hasn't sent a price for this quote yet." : 'This quote has already been booked or closed.');
        }
        $live = Appointment::where('quote_id', $quote->id)
            ->where(fn ($q) => $q->whereNull('appointment_status')->orWhereNotIn('appointment_status', AppointmentStatus::DEAD))
            ->exists();
        if ($live) {
            throw CustomerRuleViolation::conflict('You already have an appointment for this quote. Open it to reschedule.');
        }

        $hours = $this->pricing->hours($quote->estimate_time);
        $deposit = $this->pricing->deposit($quote);

        $appointment = DB::transaction(function () use ($quote, $slot, $hours, $deposit): Appointment {
            User::whereKey($quote->artist_id)->lockForUpdate()->first();
            $travel = $this->slots->assertBookable((int) $quote->artist_id, $slot->date, $slot->time, $hours, $slot->travelConfirmed);
            $start = ShopTime::at($slot->date, $slot->time);

            $a = new Appointment;
            $a->forceFill([
                'appointment_identifier' => $this->identifier(),
                'artist_id' => $quote->artist_id,
                'user_id' => $quote->user_id,
                'quote_id' => $quote->id,
                'design_name' => $quote->design_name,
                'availability' => $slot->date,
                'start_datetime' => $start->format('Y-m-d H:i:s'),
                'end_datetime' => $start->addMinutes((int) round($hours * 60))->format('Y-m-d H:i:s'),
                'total_quote' => $this->pricing->price($quote),
                'deposit_required' => $deposit > 0 ? 'Yes' : 'No',
                'notes' => $quote->description,
                'message' => $travel ? $this->slots->travelLine($travel) : null,
                'appointment_status' => $deposit > 0 ? 'BOOKED_DEPOSIT_REQUIRED' : 'CONFIRMED',
                'isarchive' => 0,
                'reschedule_count' => 0,
            ])->save();
            $quote->forceFill(['status' => QuoteStatus::AppointmentBooked->column()])->save();

            return $a;
        });

        $appointment = $this->records->reload($appointment);
        $artist = $appointment->artist;
        if ($deposit > 0) {
            $this->mailer->safely(fn () => $this->mailer->sendDepositRequired($appointment, $artist, $quote->fresh(['user']) ?? $quote));
        } else {
            $this->mailer->safely(fn () => $this->mailer->sendConfirmedToCustomer($appointment));
            $this->mailer->safely(fn () => $this->mailer->sendConfirmedToArtist($appointment));
            $this->mailer->safely(fn () => UserHelper::convertToCustomer($appointment));
        }

        return $appointment;
    }

    private function identifier(): string
    {
        do {
            $id = Str::random(12);
        } while (Appointment::where('appointment_identifier', $id)->exists());

        return $id;
    }
}
