<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\People\Customers;

use App\Domain\Customer\Support\ShopTime;
use App\Domain\People\Services\CustomerJourney;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Studio › Customers row (selected with `creator_name`, `visits`, `last_appointment_at`,
 * `first_conversion_at`). @mixin User
 */
final class StudioCustomerRowResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $me = SpaSession::user()?->id;

        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'email' => (string) $this->email,
            'phone' => $this->phone ?: null,
            'state' => $this->state ?: null,
            'zipcode' => $this->zipcode ?: null,
            'avatarUrl' => SpaSession::avatarUrl($this->resource),
            'isWalkIn' => CustomerJourney::isWalkIn($this->resource),
            'convertedDate' => ShopTime::day($this->coverted_date) ?? ShopTime::day($this->first_conversion_at),
            'createdAt' => ShopTime::stamp($this->created_at),
            'createdBy' => match (true) {
                ! $this->created_by => 'Self sign-up',
                (int) $this->created_by === (int) $me => 'You',
                default => (string) ($this->creator_name ?: '—'),
            },
            'appointments' => (int) $this->visits,
            'lastAppointmentAt' => ShopTime::stamp($this->last_appointment_at),
        ];
    }
}
