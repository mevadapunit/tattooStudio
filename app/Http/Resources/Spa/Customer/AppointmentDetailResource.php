<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Customer;

use App\Domain\Customer\Services\BodyZones;
use App\Domain\Customer\Services\BookingTimeline;
use App\Domain\Customer\Services\DepositMethods;
use App\Domain\Customer\Services\QuotePricing;
use App\Domain\Customer\Services\SlotFinder;
use App\Domain\Customer\Support\MediaUrls;
use App\Domain\Customer\Support\ShopTime;
use App\Models\Appointment;
use Illuminate\Http\Request;

/**
 * Appointment page payload: the row plus history, quote, where to pay and the timeline
 * (reference `presentAppointmentDetail`).
 *
 * @mixin Appointment
 */
final class AppointmentDetailResource extends AppointmentResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Appointment $a */
        $a = $this->resource;
        $q = $a->quote;
        $pricing = app(QuotePricing::class);
        $start = ShopTime::parse($a->start_datetime);
        $end = ShopTime::parse($a->end_datetime);

        return parent::toArray($request) + [
            'oldDateLabel' => ShopTime::longDate($a->old_start_datetime),
            'oldTimeLabel' => ShopTime::range($a->old_start_datetime, $a->old_end_datetime),
            'transactionId' => $a->transaction_id,
            'paymentMethod' => $a->payment_method,
            'hasReceipt' => (bool) ($a->deposit_receipt ?? null),
            'paidByCard' => false,
            'cardPay' => false,
            'reason' => $a->reason,
            'notes' => $a->notes,
            'travelLocation' => SlotFinder::travelFromMessage($a->message),
            'durationHours' => $start && $end ? round(($end->getTimestamp() - $start->getTimestamp()) / 3600, 1) : null,
            'quote' => $q ? [
                'id' => $q->id,
                'designName' => $q->design_name,
                'size' => $q->size,
                'color' => $q->color,
                'budget' => $q->budget,
                'ageGroup' => $q->age_group,
                'whenGetTattooed' => $q->when_get_tattooed,
                'description' => $q->description,
                'placement' => app(BodyZones::class)->placementOf($q),
                'frontBackView' => $q->front_back_view ?: null,
                'referenceImageUrl' => app(MediaUrls::class)->quoteImage($q->reference_image),
                'price' => $pricing->price($q),
                'originalPrice' => $pricing->originalPrice($q),
                'discounted' => $pricing->isDiscounted($q),
                'estimateHours' => $pricing->hours($q->estimate_time),
            ] : null,
            'payment' => app(DepositMethods::class)->for($a->artist),
            'timeline' => app(BookingTimeline::class)->for($a),
        ];
    }
}
