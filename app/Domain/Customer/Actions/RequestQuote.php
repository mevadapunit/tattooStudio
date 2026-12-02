<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

use App\core\notification\NotificationInterface;
use App\Domain\Customer\DTOs\QuoteRequestData;
use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Domain\Customer\Queries\VisibleArtists;
use App\Domain\Customer\Services\BodyZones;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Quote Now: saves the request (deposit defaults from the artist) and tells the artist by email and
 * in-app notification (same Blade mail as TattoQuoteController::sendQuoteNotificationToArtist).
 */
final class RequestQuote
{
    public function __construct(
        private readonly VisibleArtists $artists,
        private readonly BodyZones $zones,
        private readonly NotificationInterface $notifications,
    ) {}

    public function handle(User $customer, QuoteRequestData $data): Quote
    {
        $artist = $this->artists->find($data->artistId)
            ?? throw CustomerRuleViolation::invalid("This artist isn't taking quote requests right now.", ['artistId' => 'Choose another artist.']);

        $zones = $this->zones->parse($data->frontBackView);
        $placement = $this->zones->placementFor($zones);

        $image = null;
        if ($data->referenceImage !== null) {
            $image = time().random_int(1000, 9999).'.'.$data->referenceImage->extension();
            $data->referenceImage->storeAs('public/quoteImage', $image);
        }

        $deposit = (float) ($artist->artistData?->deposit_amount ?? 0);
        $quote = new Quote;
        $quote->forceFill([
            'artist_id' => $artist->id,
            'user_id' => $customer->id,
            'design_name' => $data->designName,
            'size' => $data->size,
            'color' => $data->color,
            'age_group' => $data->ageGroup,
            'budget' => $data->budget,
            'when_get_tattooed' => $data->whenGetTattooed,
            'description' => $data->description,
            'front_back_view' => $zones ? implode(',', $zones) : null,
            'placement' => $placement,
            'reference_image' => $image,
            'quote_type' => 0,
            'isarchive' => 0,
            'status' => 'Requested',
            'booking_identifier' => $this->identifier(),
            'deposit_required' => $deposit > 0 ? 'Yes' : 'No',
            'deposit_amount' => $deposit > 0 ? $deposit : 0,
        ])->save();

        $this->tellArtist($quote->fresh(['artist', 'user']) ?? $quote);

        return $quote;
    }

    private function identifier(): string
    {
        do {
            $id = Str::random(12);
        } while (Quote::where('booking_identifier', $id)->exists());

        return $id;
    }

    private function tellArtist(Quote $quote): void
    {
        $artist = $quote->artist;
        $user = $quote->user;
        try {
            Mail::send('admin.email.new_quote_submitted', [
                'quote' => $quote,
                'user' => $user,
                'artist' => $artist,
                'viewQuoteUrl' => route('admin.getQuote'),
            ], function ($message) use ($artist, $quote): void {
                $message->to($artist->email)->subject('New Tattoo Quote Request: '.$quote->design_name);
            });
            $this->notifications->createNotification([
                'receiver_id' => $artist->id,
                'sender_id' => $user->id,
                'title' => 'New Tattoo Quote Request: '.$quote->design_name,
                'message' => 'A new quote request has been submitted by '.$user->name.' for '.$quote->design_name,
                'eRead' => false,
                'created_at' => now('America/Los_Angeles'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to send new quote notification to artist '.($artist->id ?? '?').' for quote '.$quote->id.': '.$e->getMessage());
        }
    }
}
