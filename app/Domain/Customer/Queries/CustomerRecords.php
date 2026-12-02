<?php

declare(strict_types=1);

namespace App\Domain\Customer\Queries;

use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Models\Appointment;
use App\Models\Quote;

/**
 * The signed-in customer's own quotes and appointments. Anything else is a 404, never a 403.
 * Old email links use the 12-character identifiers, in-app links the numeric ids.
 */
final class CustomerRecords
{
    public function quote(int $customerId, string $ref): Quote
    {
        $quote = Quote::with(['artist.artistData'])
            ->where('user_id', $customerId)
            ->where('isarchive', 0)
            ->where('quote_type', 0)
            ->where(fn ($q) => ctype_digit($ref) && strlen($ref) <= 9
                ? $q->where('id', (int) $ref)->orWhere('booking_identifier', $ref)
                : $q->where('booking_identifier', $ref))
            ->first();

        return $quote ?? throw CustomerRuleViolation::notFound('Quote');
    }

    public function appointment(int $customerId, string $ref): Appointment
    {
        $with = ['artist.artistData', 'quote', 'user'];
        $appointment = Appointment::with($with)->where('user_id', $customerId)->where('appointment_identifier', $ref)->first();
        if ($appointment === null && preg_match('/^\d{1,9}$/', $ref)) {
            $appointment = Appointment::with($with)->where('user_id', $customerId)->where('id', (int) $ref)->first();
        }

        return $appointment ?? throw CustomerRuleViolation::notFound('Appointment');
    }

    public function reload(Appointment $appointment): Appointment
    {
        return $appointment->fresh(['artist.artistData', 'quote', 'user']) ?? $appointment;
    }
}
