<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Bookings;

use App\Domain\Bookings\Enums\ReviewStatus;
use App\Models\Spa\Reviews\CustomerReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CustomerReview */
final class ReviewResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $status = $this->resource->status();

        return [
            'id' => $this->id,
            'status' => $status->value,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'customerName' => $this->customer_name,
            'customerId' => $this->customer_id,
            'email' => $this->email,
            'designName' => $this->design_name,
            'appointment' => $this->appointment ? ['id' => $this->appointment->id, 'identifier' => $this->appointment->appointment_identifier] : null,
            'paymentId' => $this->payment_id,
            'artist' => ['id' => (int) $this->artist_id, 'name' => $this->artist?->name ?? '—'],
            'requestedAt' => $this->requested_at?->toIso8601ZuluString(),
            'expiresAt' => $this->expires_at?->toIso8601ZuluString(),
            'remindedAt' => $this->reminded_at?->toIso8601ZuluString(),
            'submittedAt' => $this->submitted_at?->toIso8601ZuluString(),
            'createdAt' => $this->created_at?->toIso8601ZuluString(),
            'updatedAt' => $this->updated_at?->toIso8601ZuluString(),
            'canResend' => $status === ReviewStatus::Waiting,
        ];
    }
}
