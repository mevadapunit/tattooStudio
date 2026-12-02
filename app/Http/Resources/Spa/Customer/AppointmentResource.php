<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Customer;

use App\Domain\Customer\Enums\AppointmentStatus;
use App\Domain\Customer\Services\AppointmentPermissions;
use App\Domain\Customer\Support\ShopTime;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A customer's appointment row with what they may do next (reference `presentAppointmentRow`).
 *
 * @mixin Appointment
 */
class AppointmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Appointment $a */
        $a = $this->resource;
        $permissions = app(AppointmentPermissions::class);
        $perm = $permissions->for($a);

        return [
            'id' => $a->id,
            'identifier' => $a->appointment_identifier,
            'designName' => $a->design_name ?: $a->quote?->design_name,
            'status' => $a->appointment_status,
            'statusLabel' => $perm['heldExpired'] ? 'Not Booked · Held Time Passed' : AppointmentStatus::labelFor($a->appointment_status),
            'startAt' => ShopTime::stamp($a->start_datetime),
            'endAt' => ShopTime::stamp($a->end_datetime),
            'date' => ShopTime::day($a->start_datetime),
            'dateLabel' => ShopTime::longDate($a->start_datetime),
            'timeLabel' => ShopTime::range($a->start_datetime, $a->end_datetime),
            'totalQuote' => $a->total_quote !== null && $a->total_quote !== '' ? (float) $a->total_quote : null,
            'deposit' => $permissions->deposit($a),
            'depositPaid' => $a->deposit_amount !== null && $a->deposit_amount !== '' ? (float) $a->deposit_amount : null,
            'rescheduleCount' => (int) ($a->reschedule_count ?? 0),
            'createdAt' => ShopTime::stamp($a->created_at),
            'artist' => $a->artist ? new ArtistCardResource($a->artist) : null,
        ] + $perm;
    }
}
