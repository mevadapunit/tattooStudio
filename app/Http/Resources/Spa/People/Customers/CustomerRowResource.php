<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\People\Customers;

use App\Domain\Customer\Support\ShopTime;
use App\Domain\People\Services\CustomerJourney;
use App\Domain\People\Support\Phone;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Admin › Customers row (selected with `creator_name` / `creator_type`). @mixin User */
final class CustomerRowResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'username' => (string) $this->username,
            'email' => (string) $this->email,
            'phone' => $this->phone ?: null,
            'phoneFormatted' => Phone::format($this->phone),
            'state' => $this->state ?: null,
            'zipcode' => $this->zipcode ?: null,
            'isWalkIn' => CustomerJourney::isWalkIn($this->resource),
            'role' => 'CUSTOMER',
            'avatarUrl' => SpaSession::avatarUrl($this->resource),
            'emailVerified' => $this->email_verified_at !== null,
            'createdAt' => ShopTime::stamp($this->created_at),
            'createdBy' => $this->created_by && $this->creator_name
                ? ['id' => (int) $this->created_by, 'name' => (string) $this->creator_name, 'role' => strtoupper((string) $this->creator_type)]
                : null,
        ];
    }
}
