<?php

declare(strict_types=1);

namespace App\Domain\Money\Actions;

use App\Domain\Bookings\Services\ConsentLinkMailer;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Services\ConsentLookup;
use App\Domain\Money\Support\Mailable;
use App\Models\BodyPlacementMapping;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * "Send consent link" from the walk-in payment form: reuse the customer's pending walk-in quote,
 * or open a new one when none exists or the last form was already used by a payment.
 */
final class SendWalkInConsent
{
    public function __construct(
        private readonly ConsentLookup $consent,
        private readonly ConsentLinkMailer $mailer,
    ) {}

    /** @param array<string, mixed> $details design, price, placementId @return array{quoteId: int, message: string} */
    public function handle(int $artistId, int $customerId, array $details): array
    {
        $customer = User::query()->whereKey($customerId)->where('type', 'customer')->first() ?? throw MoneyFailure::notFound('Customer');
        if (! Mailable::ok($customer->email)) {
            throw MoneyFailure::badRequest('This customer has no email address on file. Add one to send the consent form.');
        }
        $state = $this->consent->walkIn($artistId, $customerId);
        if ($state['submitted']) {
            return ['quoteId' => (int) $state['quoteId'], 'message' => 'The consent form is already on file.'];
        }
        $placementId = ! empty($details['placementId']) ? (int) $details['placementId'] : null;
        $fields = array_filter([
            'design_name' => $details['design'] ?? null,
            'provide_price' => $details['price'] ?? null,
            'discounted_price' => $details['price'] ?? null,
            'placement' => $placementId ? (string) $placementId : null,
            'front_back_view' => $placementId ? BodyPlacementMapping::query()->where('placement_id', $placementId)->value('body_placement_value') : null,
        ], fn ($v) => $v !== null && $v !== '');

        $quote = $state['quoteId'] ? Quote::query()->find($state['quoteId']) : null;
        if ($quote) {
            $quote->forceFill($fields)->save();
        } else {
            $quote = new Quote;
            $quote->forceFill($fields + ['artist_id' => $artistId, 'user_id' => $customerId, 'quote_type' => 1, 'booking_identifier' => Str::random(12), 'link_send_status' => '0', 'is_consent_used' => 0])->save();
        }
        if (! $this->mailer->send($quote)) {
            throw MoneyFailure::conflict('Failed to send consent email. Please try again.');
        }
        Quote::query()->whereKey($quote->id)->update(['link_send_status' => '1']);

        return ['quoteId' => (int) $quote->id, 'message' => "Consent form sent to {$customer->email}."];
    }
}
