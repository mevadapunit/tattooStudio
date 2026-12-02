<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Customer;

use App\Domain\Customer\Enums\QuoteStatus;
use App\Domain\Customer\Services\BodyZones;
use App\Domain\Customer\Services\QuotePricing;
use App\Domain\Customer\Support\MediaUrls;
use App\Domain\Customer\Support\ShopTime;
use App\Models\Appointment;
use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A customer's quote (reference `presentQuote`). `action`: "await" = price not sent yet,
 * "book" = Book now, "view" = open the appointment.
 *
 * @mixin Quote
 */
final class QuoteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Quote $q */
        $q = $this->resource;
        $pricing = app(QuotePricing::class);
        $status = QuoteStatus::fromColumn($q->status);
        $priced = $status !== QuoteStatus::Requested && ($pricing->originalPrice($q) ?? 0) > 0;
        $appt = Appointment::where('quote_id', $q->id)->orderByDesc('id')->first();
        $apptDead = $appt === null || in_array($appt->appointment_status, ['CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED'], true);
        $bookable = $status->isBookable() && $apptDead;

        return [
            'id' => $q->id,
            'designName' => $q->design_name,
            'size' => $q->size,
            'color' => $q->color,
            'budget' => $q->budget,
            'ageGroup' => $q->age_group,
            'whenGetTattooed' => $q->when_get_tattooed,
            'description' => $q->description,
            'frontBackView' => $q->front_back_view ?: null,
            'placement' => app(BodyZones::class)->placementOf($q),
            'referenceImageUrl' => app(MediaUrls::class)->quoteImage($q->reference_image),
            'status' => $status->value,
            'createdAt' => ShopTime::stamp($q->created_at),
            'price' => $priced ? $pricing->price($q) : null,
            'originalPrice' => $priced ? $pricing->originalPrice($q) : null,
            'discounted' => $priced && $pricing->isDiscounted($q),
            'discountedUntil' => $q->discounted_date ? ShopTime::day($q->discounted_date) : null,
            'deposit' => $pricing->deposit($q),
            'estimateHours' => $priced ? $pricing->hours($q->estimate_time) : null,
            'artist' => $q->artist ? new ArtistCardResource($q->artist) : null,
            'appointment' => $appt ? [
                'id' => $appt->id,
                'identifier' => $appt->appointment_identifier,
                'status' => $appt->appointment_status,
                'startAt' => ShopTime::stamp($appt->start_datetime),
            ] : null,
            // Legacy "View Link": the submitted consent & medical form (link_send_status = 2).
            'consentForm' => (int) $q->link_send_status === 2 && $q->pdf_path
                ? ['submittedAt' => ShopTime::stamp($q->updated_at), 'pdfUrl' => $q->pdf_path]
                : null,
            'action' => match (true) {
                $bookable => 'book',
                $appt !== null => 'view',
                $status === QuoteStatus::Requested => 'await',
                default => 'none',
            },
        ];
    }
}
