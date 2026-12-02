<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Customer;

use App\Domain\Customer\Support\ShopTime;
use App\Models\PaymentModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One of the customer's payments (Invoices list).
 *
 * @mixin PaymentModel
 */
final class InvoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var PaymentModel $p */
        $p = $this->resource;
        $paid = (float) ($p->deposit_total ?? 0);
        $due = (float) ($p->total_due ?? 0);

        return [
            'id' => $p->id,
            'invoiceNumber' => 'INV-'.str_pad((string) $p->id, 5, '0', STR_PAD_LEFT),
            'date' => ShopTime::day($p->date),
            'artist' => $p->artist ? ['id' => $p->artist->id, 'name' => $p->artist->name] : null,
            'appointment' => $p->appointment ? ['id' => $p->appointment->id, 'identifier' => $p->appointment->appointment_identifier] : null,
            'design' => $p->design,
            'placement' => $p->placementData?->title,
            'price' => (float) ($p->price ?? 0),
            'paid' => $paid,
            'tips' => (float) ($p->tips ?? 0),
            'fees' => (float) ($p->fees ?? 0),
            'due' => $due,
            'status' => $due <= 0 ? 'PAID' : ($paid > 0 ? 'PARTIAL' : 'UNPAID'),
        ];
    }
}
