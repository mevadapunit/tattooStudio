<?php

namespace App\core\appointment;
interface AppointmentInterface
{
    public function createAppointment(array $data);
    public function updateAppointment($id, array $data);
    public function getAppointmentById($id);
    public function updateAppointmentStatus($id, $status);
    //public function getAvailableSlots($artistId, $date, $durationHours);
    public function getAvailableSlots($artistId, $date, $durationHours,$quoteId);
    public function getAppointmentByIdentifier($appointmentIdentifier);
    public function appointmentIdentifierExists(string $identifier): bool;
    public function getAppointmentByQuoteUserArtist($quoteId, $userId, $artistId);
    public function getAppointmentByQuoteId($quoteId);
}
