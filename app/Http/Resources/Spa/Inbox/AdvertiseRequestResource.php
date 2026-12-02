<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Inbox;

use App\Domain\PublicSite\Enums\ReviewStatus;
use App\Models\AdvertiseHere;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AdvertiseHere */
final class AdvertiseRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $image = (string) $this->image;

        return [
            'id' => (int) $this->id,
            'companyName' => $this->company_name ?: null,
            'contactPerson' => $this->contact_person,
            'website' => $this->website ?: null,
            'email' => $this->email,
            'phone' => $this->phone ?: null,
            'description' => $this->description,
            'link' => $this->link,
            'status' => (ReviewStatus::tryFrom((string) $this->status) ?? ReviewStatus::Pending)->api(),
            'imageUrl' => $image === '' ? null : (preg_match('#^https?://#', $image) ? $image : asset('storage/'.ltrim($image, '/'))),
            'createdAt' => $this->created_at?->format('Y-m-d\TH:i:s'),
        ];
    }
}
