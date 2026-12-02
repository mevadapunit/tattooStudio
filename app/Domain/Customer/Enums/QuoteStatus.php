<?php

declare(strict_types=1);

namespace App\Domain\Customer\Enums;

/**
 * Quote status as the API speaks it (`REQUESTED`, …). The `quotes.status` column keeps the legacy
 * Laravel spelling (`Requested`, `PriceProposed`, …), so every read and write goes through here.
 */
enum QuoteStatus: string
{
    case Requested = 'REQUESTED';
    case PriceProposed = 'PRICE_PROPOSED';
    case DiscountOffered = 'DISCOUNT_OFFERED';
    case AppointmentBooked = 'APPOINTMENT_BOOKED';
    case CancelledAppointment = 'CANCELLED_APPOINTMENT';

    /** Legacy column value → enum (a blank status is a fresh request). */
    public static function fromColumn(?string $value): self
    {
        return match ($value) {
            'PriceProposed' => self::PriceProposed,
            'DiscountOffered' => self::DiscountOffered,
            'AppointmentBooked' => self::AppointmentBooked,
            'CancelledAppointment' => self::CancelledAppointment,
            default => self::Requested,
        };
    }

    public function column(): string
    {
        return match ($this) {
            self::Requested => 'Requested',
            self::PriceProposed => 'PriceProposed',
            self::DiscountOffered => 'DiscountOffered',
            self::AppointmentBooked => 'AppointmentBooked',
            self::CancelledAppointment => 'CancelledAppointment',
        };
    }

    /** A priced quote the customer can turn into an appointment. */
    public function isBookable(): bool
    {
        return $this === self::PriceProposed || $this === self::DiscountOffered;
    }

    /**
     * List tabs → statuses (reference `STATUS_TABS`).
     *
     * @return list<self>|null
     */
    public static function forTab(string $tab): ?array
    {
        return match ($tab) {
            'requested' => [self::Requested],
            'priced' => [self::PriceProposed, self::DiscountOffered],
            'booked' => [self::AppointmentBooked],
            'cancelled' => [self::CancelledAppointment],
            default => null,
        };
    }

    /** @return list<string> */
    public static function columns(array $statuses): array
    {
        return array_map(fn (self $s): string => $s->column(), $statuses);
    }
}
