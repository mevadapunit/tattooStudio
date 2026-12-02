<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Reviews;

use App\Domain\Bookings\Services\PublicReviews;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Bookings\SubmitReviewRequest;
use Illuminate\Http\JsonResponse;

/** The public /review/<token> page (no sign-in). */
final class PublicReviewController extends SpaController
{
    private const ALREADY = "You've already left a review for this tattoo. Thank you!";

    public function __construct(private readonly PublicReviews $reviews) {}

    public function show(string $token): JsonResponse
    {
        return response()->json($this->reviews->page($this->reviews->find($token)))->header('Cache-Control', 'private, no-store');
    }

    public function submit(SubmitReviewRequest $request, string $token): JsonResponse
    {
        $review = $this->reviews->find($token) ?? $this->fail(404, 'NOT_FOUND', "This review link isn't valid. It may have been replaced by a newer email.");
        if ($review->submitted_at) {
            $this->fail(409, 'CONFLICT', self::ALREADY);
        }
        if ($review->expires_at?->isPast()) {
            $this->fail(400, 'BAD_REQUEST', 'This review link has expired.');
        }
        if (! $this->reviews->submit($review, (int) $request->validated('rating'), $request->validated('comment'))) {
            $this->fail(409, 'CONFLICT', self::ALREADY);
        }
        $review->refresh();

        return $this->ok([
            'message' => 'Thank you! Your review was sent.',
            'review' => ['rating' => $review->rating, 'comment' => $review->comment, 'submittedAt' => $review->submitted_at?->toIso8601ZuluString()],
        ]);
    }
}
