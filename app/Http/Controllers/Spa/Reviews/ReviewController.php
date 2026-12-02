<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Reviews;

use App\Domain\Bookings\Queries\ReviewQuery;
use App\Domain\Bookings\Services\ReviewRequests;
use App\Domain\Spa\Enums\PanelRole;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Bookings\ListReviewsRequest;
use App\Http\Resources\Spa\Bookings\ReviewResource;
use App\Models\Appointment;
use App\Models\Spa\Reviews\CustomerReview;
use App\Policies\CustomerReviewPolicy;
use Illuminate\Http\JsonResponse;

/** Customer reviews for the artist (own) and admins (all, plus resend). */
final class ReviewController extends SpaController
{
    private const SORT = ['requestedAt' => 'requested_at', 'submittedAt' => 'submitted_at', 'rating' => 'rating', 'customerName' => 'customer_name'];

    public function __construct(private readonly ReviewQuery $reviews, private readonly CustomerReviewPolicy $policy) {}

    public function index(ListReviewsRequest $request): JsonResponse
    {
        $query = $this->reviews->build($this->user(), $this->panelRole(), $request->filters());

        return response()->json($this->paginate($query, $request, self::SORT, fn (CustomerReview $r) => (new ReviewResource($r))->resolve($request), '-requestedAt'));
    }

    public function summary(ListReviewsRequest $request): JsonResponse
    {
        return response()->json($this->reviews->summary($this->user(), $this->panelRole(), $request->filters()));
    }

    /** The review card on the appointment page. */
    public function forAppointment(ListReviewsRequest $request, int $id): JsonResponse
    {
        $appointment = Appointment::find($id, ['id', 'artist_id', 'completed_at']);
        if (! $appointment || ($this->panelRole() === PanelRole::Artist && (int) $appointment->artist_id !== (int) $this->user()->id)) {
            $this->notFound('Appointment');
        }
        $review = CustomerReview::with(['artist:id,name', 'appointment:id,appointment_identifier'])->where('appointment_id', $id)->first();

        return response()->json(['done' => (bool) $appointment->completed_at, 'review' => $review ? (new ReviewResource($review))->resolve($request) : null]);
    }

    /** Admin: email the link again (new link, 30 more days). */
    public function resend(ReviewRequests $requests, int $id): JsonResponse
    {
        $review = CustomerReview::find($id) ?? $this->notFound('Review');
        $decision = $this->policy->resend($this->user(), $review);
        if ($decision->denied()) {
            $this->fail(403, 'FORBIDDEN', (string) $decision->message());
        }
        if ($error = $requests->resend($review)) {
            $this->fail(409, 'CONFLICT', $error);
        }

        return $this->ok(['message' => "Review email sent to {$review->customer_name} again. The new link works for ".ReviewRequests::LINK_DAYS.' days.']);
    }

    private function panelRole(): PanelRole
    {
        return PanelRole::from((string) $this->role());
    }
}
