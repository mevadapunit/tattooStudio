<?php

namespace App\core\appointment;

use App\Models\Appointment;
use App\Models\Quote;
use App\Models\User;
use Carbon\Carbon;

class AppointmentRepository implements AppointmentInterface
{
    public function createAppointment(array $data)
    {
        return Appointment::create($data);
    }
    /**
     * Update an existing appointment.
     *
     * @param int $id
     * @param array $data
     * @return \App\Models\Appointment
     */
    public function updateAppointment($id, array $data)
    {
        $appointment = Appointment::findOrFail($id);
        $appointment->update($data);
        return $appointment;
    }

    // public function getAppointmentById($id)
    // {
    //     return Appointment::findOrFail($id);
    // }
    public function getAppointmentById($id)
    {
        return Appointment::with(['artist', 'quote', 'artist.artistData', 'user','payment'])->findOrFail($id);
    }

    

    public function updateAppointmentStatus($id, $status)
    {
        $appointment = $this->getAppointmentById($id);
        $appointment->appointment_status = $status;
        $appointment->save();
        return $appointment;
    }
  
    public function getAvailableSlots($artistId, $date, $durationHours, $quoteId)
    {
        $artist = User::findOrFail($artistId);
        $timeTable = $artist->timeData;
        $day = strtolower(Carbon::parse($date)->format('l'));

        if ($day === 'thursday') {
            $day = 'thrusday';
        } elseif ($day === 'saturday') {
            $day = 'saterday';
        }

        $from = $timeTable->{$day . '_from'};
        $to = $timeTable->{$day . '_to'};

        if ($from === '00:00' || $to === '00:00') {
            return [];
        }

        $appointment = Appointment::where('quote_id', $quoteId)
            ->where('appointment_status', '!=', 'RESCHEDULE_REQUESTED')
            ->first();

        $isOldBookedDate = $appointment && Carbon::parse($appointment->start_datetime)->format('Y-m-d') === $date;
        $isPastDate = Carbon::parse($date)->isPast();

        if ($isOldBookedDate && $isPastDate) {
            $oldBookedSlots = [];
            $previousStart = Carbon::parse($appointment->start_datetime);
            $previousEnd = Carbon::parse($appointment->end_datetime);

            $currentSlot = $previousStart;
            while ($currentSlot <= $previousEnd) {
                $oldBookedSlots[] = $currentSlot->format('h:00 A');
                $currentSlot->addHour();
            }

            return $oldBookedSlots;
        }

        $allSlots = [];
        $startTime = Carbon::parse($from);
        $endTime = Carbon::parse($to);

        while ($startTime <= $endTime) {
            $allSlots[] = $startTime->format('h:00 A');
            $startTime->addHour();
        }

        $bookedSlots = Appointment::where('artist_id', $artistId)
            ->whereDate('start_datetime', $date)
            ->whereNotIn('appointment_status', ['CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED'])
            ->get();

        $bookedRanges = [];
        foreach ($bookedSlots as $bookedAppointment) {
            $start = Carbon::parse($bookedAppointment->start_datetime);
            $end = Carbon::parse($bookedAppointment->end_datetime);
            $bookedRanges[] = [
                'start' => $start->format('h:00 A'),
                'end' => $end->format('h:00 A'),
                'quote_id' => $bookedAppointment->quote_id,
                'appointment_id' => $bookedAppointment->id,
                'appointment_status' => $bookedAppointment->appointment_status,
            ];
        }

        $availableSlots = [];
        foreach ($allSlots as $slot) {
            $slotTime = Carbon::parse($slot);
            $durationHours = (float)$durationHours;
            $slotEndTime = (clone $slotTime)->addHours($durationHours);

            if ($slotEndTime > Carbon::parse($to)) {
                continue;
            }

            $isBooked = false;
            foreach ($bookedRanges as $range) {
                $rangeStart = Carbon::parse($range['start']);
                $rangeEnd = Carbon::parse($range['end']);

                if ($slotTime < $rangeEnd && $slotEndTime > $rangeStart) {
                    $isBooked = true;
                    break;
                }
            }

            if ($isOldBookedDate) {
                $existingStart = Carbon::parse($appointment->start_datetime);
                $existingEnd = Carbon::parse($appointment->end_datetime);
                if ($slotTime >= $existingStart && $slotTime < $existingEnd) {
                    $isBooked = true;
                }
            }

            if (!$isBooked) {
                $availableSlots[] = $slot;
            }
        }

        if ($isOldBookedDate) {
            $oldBookedSlots = [];
            $previousStart = Carbon::parse($appointment->start_datetime);
            $previousEnd = Carbon::parse($appointment->end_datetime);

            $currentSlot = $previousStart;
            while ($currentSlot <= $previousEnd) {
                $oldBookedSlots[] = $currentSlot->format('h:00 A');
                $currentSlot->addHour();
            }

            $slots = array_unique(array_merge($oldBookedSlots, $availableSlots));
            usort($slots, function($a, $b) {
                return strtotime($a) - strtotime($b);
            });
            return $slots;
        }

        usort($availableSlots, function($a, $b) {
            return strtotime($a) - strtotime($b);
        });

        return $availableSlots;
    }

    public function getAppointmentByIdentifier($appointmentIdentifier)
    {
        $find =  Appointment::with(['artist', 'quote', 'artist.artistData', 'user'])
                ->where('appointment_identifier', $appointmentIdentifier)->first();
        if ($find) {
            return $find;
        } else {
            return 'Not Found';
        }
    }
    /**
     * Check if an appointment identifier already exists in the database.
     *
     * @param string $identifier
     * @return bool
     */
    public function appointmentIdentifierExists(string $identifier): bool
    {
        return Appointment::where('appointment_identifier', $identifier)->exists();
    }

    /**
     * Get an appointment by quote_id, user_id, and artist_id.
     *
     * @param int $quoteId
     * @param int $userId
     * @param int $artistId
     * @return \App\Models\Appointment|null
     */
    public function getAppointmentByQuoteUserArtist($quoteId, $userId, $artistId)
    {
        return Appointment::where('quote_id', $quoteId)
            ->where('user_id', $userId)
            ->where('artist_id', $artistId)
            ->first();
    }
    /**
     * Get an appointment by quote_id.
     *
     * @param int $quoteId
     * @return \App\Models\Appointment|null
     */
    public function getAppointmentByQuoteId($quoteId)
    {
        return Appointment::where('quote_id', $quoteId)
            ->first();
    }
}
