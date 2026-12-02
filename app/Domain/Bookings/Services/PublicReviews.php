<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Services;

use App\core\notification\NotificationInterface;
use App\Models\ArtistData;
use App\Models\Spa\Reviews\CustomerReview;
use App\Models\User;
use Psr\Log\LoggerInterface;

/** The public /review/<token> page: what it may show, and the one-time submit. */
final class PublicReviews
{
    public function __construct(
        private readonly ReviewRequests $requests,
        private readonly NotificationInterface $notifications,
        private readonly LoggerInterface $log,
    ) {}

    public function find(string $token): ?CustomerReview
    {
        if (! preg_match('/^[A-Za-z0-9_-]{20,100}$/', $token)) {
            return null;
        }

        return CustomerReview::where('token_hash', CustomerReview::hashToken($token))->first();
    }

    /**
     * State + context for the page: artist, design, date and the customer's first name only.
     *
     * @return array<string, mixed>
     */
    public function page(?CustomerReview $review): array
    {
        if (! $review) {
            return ['state' => 'invalid'];
        }
        $artist = User::find($review->artist_id);
        $avatar = $artist?->profile_image ? 'storage/ProfileImage/'.$artist->profile_image : null;
        $ctx = [
            'artist' => [
                'name' => $artist?->name ?: 'Your artist',
                'avatarUrl' => $avatar && is_file(public_path($avatar)) ? asset($avatar) : null,
                'shopName' => ArtistData::where('artist_id', $review->artist_id)->value('shop_name'),
            ],
            'designName' => $review->design_name,
            'date' => $this->requests->tattooDate($review)->format('Y-m-d'),
            'firstName' => preg_split('/\s+/', trim($review->customer_name))[0] ?: 'there',
            'expiresAt' => $review->expires_at?->toIso8601ZuluString(),
        ];
        if ($review->submitted_at) {
            return ['state' => 'submitted'] + $ctx + ['review' => ['rating' => $review->rating, 'comment' => $review->comment, 'submittedAt' => $review->submitted_at->toIso8601ZuluString()]];
        }

        return ['state' => $review->expires_at && $review->expires_at->isPast() ? 'expired' : 'open'] + $ctx;
    }

    /** Saves the first submit only (a double tap can't overwrite it); false when already reviewed. */
    public function submit(CustomerReview $review, int $rating, ?string $comment): bool
    {
        $comment = trim((string) $comment) ?: null;
        $won = CustomerReview::whereKey($review->id)->whereNull('submitted_at')->update(['rating' => $rating, 'comment' => $comment, 'submitted_at' => now(), 'updated_at' => now()]);
        if (! $won) {
            return false;
        }
        $stars = str_repeat('★', $rating).str_repeat('☆', 5 - $rating);
        $snippet = $comment ? ' · “'.(mb_strlen($comment) > 80 ? mb_substr($comment, 0, 79).'…' : $comment).'”' : '';
        try {
            $this->notifications->createNotification([
                'receiver_id' => $review->artist_id,
                'sender_id' => $review->customer_id,
                'title' => "New review {$stars}",
                'message' => $review->customer_name.($review->design_name ? " · {$review->design_name}" : '').$snippet,
                'eRead' => false,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $this->log->error('Bookings: review notification not stored - '.$e->getMessage());
        }

        return true;
    }
}
