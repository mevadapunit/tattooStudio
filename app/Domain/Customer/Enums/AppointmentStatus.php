<?php

declare(strict_types=1);

namespace App\Domain\Customer\Enums;

/** `appointments.appointment_status`, with the customer-facing rule groups of the reference API. */
enum AppointmentStatus: string
{
    case BookedDepositRequired = 'BOOKED_DEPOSIT_REQUIRED';
    case DepositSubmitted = 'DEPOSIT_SUBMITTED';
    case DepositVerificationFailed = 'DEPOSIT_VERIFICATION_FAILED';
    case DepositVerified = 'DEPOSIT_VERIFIED';
    case BookedNoDeposit = 'BOOKED_NO_DEPOSIT';
    case Confirmed = 'CONFIRMED';
    case RescheduleRequested = 'RESCHEDULE_REQUESTED';
    case Rescheduled = 'RESCHEDULED';
    case CancellationRequested = 'CANCELLATION_REQUESTED';
    case Cancelled = 'CANCELLED';
    case RefundInitiated = 'REFUND_INITIATED';
    case RefundCompleted = 'REFUND_COMPLETED';

    /** Customer reschedules per appointment (legacy server gate: blocked once reschedule_count >= 2). */
    public const RESCHEDULE_LIMIT = 2;

    /** Statuses that free the artist's slot. */
    public const DEAD = ['CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED'];

    /** Closed: no reschedule, cancel or payment. */
    public const CLOSED = ['CANCELLED', 'CANCELLATION_REQUESTED', 'REFUND_INITIATED', 'REFUND_COMPLETED'];

    /** Statuses the customer may reschedule from. */
    public const RESCHEDULABLE = ['BOOKED_DEPOSIT_REQUIRED', 'DEPOSIT_SUBMITTED', 'DEPOSIT_VERIFICATION_FAILED', 'DEPOSIT_VERIFIED', 'BOOKED_NO_DEPOSIT', 'CONFIRMED', 'RESCHEDULE_REQUESTED', 'RESCHEDULED'];

    /** "Confirm" link from emails: only from states already cleared to go ahead. */
    public const CONFIRMABLE = ['BOOKED_NO_DEPOSIT', 'DEPOSIT_VERIFIED', 'RESCHEDULED', 'CONFIRMED'];

    /** "Needs action" tab. */
    public const ACTION = ['BOOKED_DEPOSIT_REQUIRED', 'DEPOSIT_VERIFICATION_FAILED'];

    /** Booked and cleared to go ahead. */
    public const GOING_AHEAD = ['CONFIRMED', 'RESCHEDULED', 'DEPOSIT_VERIFIED', 'BOOKED_NO_DEPOSIT'];

    public function label(): string
    {
        return match ($this) {
            self::BookedDepositRequired => 'Time Held · Deposit Due',
            self::DepositSubmitted => 'Deposit Sent · Being Checked',
            self::DepositVerificationFailed => 'Deposit Verification Failed',
            self::DepositVerified => 'Booked · Deposit Paid',
            self::BookedNoDeposit => 'Booked (No Deposit)',
            self::Confirmed => 'Confirmed Booking',
            self::RescheduleRequested => 'Reschedule Requested by Customer',
            self::Rescheduled => 'Rescheduled Booking',
            self::CancellationRequested => 'Cancellation Requested',
            self::Cancelled => 'Booking Cancelled',
            self::RefundInitiated => 'Refund Initiated',
            self::RefundCompleted => 'Refund Completed',
        };
    }

    public static function labelFor(?string $status): string
    {
        return $status === null ? 'Pending' : (self::tryFrom($status)?->label() ?? $status);
    }

    public static function isClosed(?string $status): bool
    {
        return $status !== null && in_array($status, self::CLOSED, true);
    }
}
