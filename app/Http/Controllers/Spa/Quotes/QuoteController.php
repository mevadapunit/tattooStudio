<?php

namespace App\Http\Controllers\Spa\Quotes;

use App\core\notification\NotificationInterface;
use App\Domain\Bookings\Services\CsvExport;
use App\Models\Appointment;
use App\Models\Quote;
use App\Models\Tattoform;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Customer quote requests (quote_type 0): list + archive, detail, provide price / discount,
 * move to archive, delete. Replaces DashboardController getQuote, getQuoteArchives, getDesignNames,
 * providePrice, qouteArchiveMove, deleteQuote. ARTIST sees own, SALES their artists, ADMIN all.
 */
class QuoteController extends QuotesBase
{
    public const STATUSES = ['Requested', 'PriceProposed', 'DiscountOffered', 'AppointmentBooked', 'CancelledAppointment'];
    private const LOCKED = ['DiscountOffered', 'AppointmentBooked', 'CancelledAppointment'];

    public function index(Request $request): JsonResponse
    {
        $base = $this->baseQuery($request);
        $counts = ['all' => (clone $base)->count()];
        foreach (self::STATUSES as $s) {
            $counts[$s] = $this->whereStatus(clone $base, $s)->count();
        }

        $status = $request->query('status');
        if (in_array($status, self::STATUSES, true)) {
            $this->whereStatus($base, $status);
        }

        $sort = ['createdAt' => 'created_at', 'price' => 'provide_price', 'status' => 'status', 'design' => 'design_name'];
        return response()->json($this->paginate($base->with('user', 'artist', 'appointment'), $request, $sort, fn (Quote $q) => $this->row($q), '-createdAt') + [
            'counts' => $counts,
            'artists' => $this->artistOptions(),
        ]);
    }

    /** Design names for the Design filter (getDesignNames). */
    public function designs(Request $request): JsonResponse
    {
        $names = $this->artistScope(Quote::query(), 'artist_id', $request)
            ->where('quote_type', 0)
            ->where('isarchive', $request->query('archived') === '1' ? 1 : 0)
            ->whereNotNull('design_name')->where('design_name', '!=', '')
            ->distinct()->orderBy('design_name')->limit(500)->pluck('design_name')->values();

        return response()->json(['data' => $names]);
    }

    public function show(int $id): JsonResponse
    {
        $q = $this->ownQuote($id, 0);
        $q->load('artistData');

        $appointments = Appointment::where('quote_id', $q->id)->orderByDesc('id')->get(['id', 'appointment_identifier', 'appointment_status', 'start_datetime']);
        $form = Tattoform::where('quote_id', $q->id)->orderByDesc('id')->first(['id']);

        return response()->json(['data' => $this->row($q) + [
            'defaultDeposit' => $this->money($q->artistData->deposit_amount ?? 0) ?? 0,
            'medicalFormId' => $form?->id,
            'appointments' => $appointments->map(fn ($a) => [
                'id' => $a->id,
                'identifier' => $a->appointment_identifier,
                'status' => $a->appointment_status,
                'startAt' => $this->stamp($a->start_datetime),
            ])->values(),
            'can' => $this->can($q),
        ]]);
    }

    /**
     * Provide price (first time) or a discounted price (second time). Same fields, status changes,
     * email (admin.email.quotepriceprovide) and in-app notification as DashboardController::providePrice.
     */
    public function price(Request $request, int $id): JsonResponse
    {
        $quote = $this->ownQuote($id, 0);
        $can = $this->can($quote);
        if ($can['locked'] || (!$can['price'] && !$can['discount'])) {
            $this->fail(409, 'LOCKED', 'The price for this quote can no longer be changed.');
        }

        $data = $request->validate([
            'providePrice' => [$can['price'] ? 'required' : 'nullable', 'numeric', 'min:0', 'max:1000000'],
            'depositAmount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'discountedPrice' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'estimateTime' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'difficultyLevel' => [$can['price'] ? 'required' : 'nullable', 'string', 'in:Low,Med,High'],
        ], [
            'providePrice.required' => 'Enter the price.',
            'estimateTime.required' => 'Estimated time must be greater than 0.',
            'estimateTime.gt' => 'Estimated time must be greater than 0.',
            'difficultyLevel.required' => 'Please select a difficulty level.',
        ]);

        // In the discount step the price is already emailed and stays as it is; the discount is
        // optional there (without one the Blade modal re-sent the price with the new deposit/time).
        $price = $can['discount'] ? (float) $quote->provide_price : (float) $data['providePrice'];
        $deposit = isset($data['depositAmount']) ? (float) $data['depositAmount'] : null;
        $discount = $can['discount'] && isset($data['discountedPrice']) ? (float) $data['discountedPrice'] : null;

        $errors = [];
        if ($price > 0 && $deposit !== null && $deposit > $price) {
            $errors['depositAmount'] = ['Deposit amount cannot be greater than the price ($' . number_format($price, 2) . ').'];
        }
        if ($discount !== null && $discount > 0 && $discount >= $price) {
            $errors['discountedPrice'] = ['Discounted price must be less than the original price ($' . number_format($price, 2) . ').'];
        }
        if ($errors) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        $quote->provide_price = $price;
        $quote->deposit_amount = $deposit;
        $quote->deposit_required = ($deposit > 0) ? 'Yes' : 'No';
        $quote->estimate_time = $data['estimateTime'];
        // age_group and color are the customer's own choices: kept as they are.
        $quote->difficulty_level = $data['difficultyLevel'] ?? $quote->difficulty_level;

        if ($discount !== null && $discount > 0) {
            $quote->discounted_price = $discount;
            $quote->discounted_date = now(self::TZ)->format('Y-m-d');
            $quote->status = 'DiscountOffered';
        } else {
            $quote->discounted_price = null;
            $quote->discounted_date = null;
            $quote->status = 'PriceProposed';
        }
        $quote->save();
        $quote->refresh()->load('user', 'artist');

        $bookingLink = url('/book-appointment/' . $quote->booking_identifier);
        $discounted = !empty($quote->discounted_price) && $quote->discounted_price != 0;
        $mailed = true;

        if ($quote->user) {
            try {
                Mail::send('admin.email.quotepriceprovide', [
                    'user_name' => $quote->user->name,
                    'size' => $quote->size,
                    'color' => $quote->color,
                    'when_to_get_tattoo' => $quote->when_get_tattooed,
                    'budget' => $quote->budget,
                    'design_name' => $quote->design_name,
                    'front_back_view' => $quote->front_back_view,
                    'extra_request' => $quote->extra_request ?? null,
                    'provide_price' => $quote->provide_price,
                    'discounted_price' => $quote->discounted_price ?? null,
                    'discounted_date' => $quote->discounted_date ? Carbon::parse($quote->discounted_date)->format('M jS Y') : null,
                    'deposit_amount' => $quote->deposit_amount ?? null,
                    'deposit_required' => ($quote->deposit_amount > 0) ? 'Yes' : 'No',
                    'estimate_time' => $quote->estimate_time ?? null,
                    'artist_name' => optional($quote->artist)->name,
                    'artist_user_name' => optional($quote->artist)->username,
                    'booking_link' => $bookingLink,
                ], function ($message) use ($quote, $discounted) {
                    $message->to($quote->user->email)->subject($discounted ? 'Tattoo Quote Discounted Price Provided' : 'Tattoo Quote Price Provided');
                });
            } catch (\Throwable $e) {
                Log::error('Quote price email failed: ' . $e->getMessage());
                $mailed = false;
            }

            app(NotificationInterface::class)->createNotification([
                'receiver_id' => $quote->user_id,
                'sender_id' => $quote->artist_id,
                'title' => ($discounted ? 'Tattoo Quote Discounted Price Provided- ' : 'Tattoo Quote Price Provided- ') . $quote->design_name,
                'message' => $this->notificationText($quote, $bookingLink),
                'eRead' => false,
                'created_at' => now(self::TZ),
            ]);
        }

        return $this->ok([
            'message' => $mailed ? 'Price updated & email sent!' : 'Price updated, but the email could not be sent.',
            'data' => $this->row($quote),
        ]);
    }

    /** Move to archive (qouteArchiveMove), limited to quotes the user may see. */
    public function archive(Request $request): JsonResponse
    {
        $request->validate(['ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['integer'], 'archived' => ['sometimes', 'boolean']], ['ids.required' => 'Select at least one row']);
        $archived = $request->boolean('archived', true);
        $n = $this->artistScope(Quote::whereIn('id', $request->input('ids'))->where('quote_type', 0), 'artist_id')->update(['isarchive' => $archived ? 1 : 0]);
        return $this->ok(['message' => "{$n} quote" . ($n === 1 ? '' : 's') . ($archived ? ' moved to the archive.' : ' restored.'), 'count' => $n]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->ownQuote($id, 0)->delete();
        return $this->ok(['message' => 'Quote deleted successfully!']);
    }

    private function baseQuery(Request $request): Builder
    {
        $query = $this->artistScope(Quote::query(), 'artist_id', $request)
            ->where('quote_type', 0)
            ->where('isarchive', $request->query('archived') === '1' ? 1 : 0);
        $this->dateRange($query, $request);

        if ($design = trim((string) $request->query('design'))) {
            $query->where('design_name', 'like', '%' . $design . '%');
        }
        if ($s = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('design_name', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")));
        }
        return $query;
    }

    private function whereStatus(Builder $query, string $status): Builder
    {
        return $status === 'Requested'
            ? $query->where(fn ($w) => $w->where('status', 'Requested')->orWhereNull('status')->orWhere('status', ''))
            : $query->where('status', $status);
    }

    /** What the price card allows, following the Blade modal's rules. */
    private function can(Quote $q): array
    {
        $locked = in_array($q->status, self::LOCKED, true);
        $hasPrice = (float) $q->provide_price > 0;
        $hasDiscount = (float) $q->discounted_price > 0;
        return [
            'locked' => $locked || ($hasPrice && $hasDiscount),
            'price' => !$locked && !$hasPrice,
            'discount' => !$locked && $hasPrice && !$hasDiscount,
        ];
    }

    private function row(Quote $q): array
    {
        $img = $q->reference_image ? 'storage/quoteImage/' . $q->reference_image : null;
        return [
            'id' => $q->id,
            'designName' => $q->design_name,
            'color' => $q->color,
            'size' => $q->size,
            'description' => $q->description,
            'whenGetTattooed' => $q->when_get_tattooed,
            'budget' => $q->budget,
            'ageGroup' => $q->age_group,
            'difficultyLevel' => $q->difficulty_level,
            'aiGeneratedPrice' => $this->money($q->ai_generated_price),
            'placement' => $q->placement ?: $q->front_back_view,
            'availability' => $this->day($q->availability),
            'referenceImageUrl' => $img && File::exists(public_path($img)) ? asset($img) : null,
            'isArchived' => (int) $q->isarchive === 1,
            'price' => $this->money($q->provide_price),
            'discountedPrice' => $this->money($q->discounted_price),
            'discountedDate' => $this->day($q->discounted_date),
            'depositAmount' => $this->money($q->deposit_amount),
            'depositRequired' => $q->deposit_required === 'Yes',
            'estimateTime' => $q->estimate_time !== null ? (float) $q->estimate_time : null,
            'status' => $q->status ?: 'Requested',
            'reminderCount' => (int) $q->reminder_count,
            'bookingIdentifier' => $q->booking_identifier,
            'createdAt' => $this->stamp($q->created_at),
            'updatedAt' => $this->stamp($q->updated_at),
            'customer' => $this->person($q->user),
            'artist' => $q->artist ? ['id' => $q->artist->id, 'name' => $q->artist->name] : null,
            'consent' => ['state' => $this->consentState($q->link_send_status), 'pdfUrl' => (string) $q->link_send_status === '2' ? $q->pdf_path : null],
            'isWalkIn' => (string) $q->quote_type === '1',
            'appointments' => $q->relationLoaded('appointment') && $q->appointment ? [[
                'id' => $q->appointment->id,
                'identifier' => $q->appointment->appointment_identifier,
                'status' => $q->appointment->appointment_status,
                'startAt' => $this->stamp($q->appointment->start_datetime),
            ]] : [],
        ];
    }

    /** CSV of the current list (same filters as index). */
    public function export(Request $request, CsvExport $csv): StreamedResponse
    {
        $query = $this->baseQuery($request)->with('user', 'artist', 'appointment')->orderByDesc('created_at');
        if (in_array($status = $request->query('status'), self::STATUSES, true)) {
            $this->whereStatus($query, $status);
        }
        $rows = $query->limit(5000)->get()->map(fn (Quote $q) => [
            'customer' => $q->user?->name,
            'email' => $q->user?->email,
            'design' => $q->design_name,
            'size' => $q->size,
            'color' => $q->color,
            'artist' => $q->artist?->name,
            'status' => $q->status ?: 'Requested',
            'price' => $this->money($q->provide_price),
            'discounted' => $this->money($q->discounted_price),
            'deposit' => $this->money($q->deposit_amount),
            'consent' => $this->consentState($q->link_send_status),
            'requested' => $this->stamp($q->created_at),
        ]);

        return $csv->download('quotes-' . now(self::TZ)->format('Y-m-d') . '.csv', [
            'customer' => 'Customer', 'email' => 'Email', 'design' => 'Design', 'size' => 'Size', 'color' => 'Color', 'artist' => 'Artist',
            'status' => 'Status', 'price' => 'Price', 'discounted' => 'Discounted price', 'deposit' => 'Deposit', 'consent' => 'Consent', 'requested' => 'Requested',
        ], $rows);
    }

    /** Same text as DashboardController::buildNotificationDescription. */
    private function notificationText(Quote $quote, string $bookingLink): string
    {
        $d = '';
        if (empty($quote->discounted_price) || $quote->discounted_price == 0) {
            $d .= "Your quote for {$quote->design_name} is now available.<br>";
            $d .= "Size: {$quote->size}<br>";
            $d .= "Color: {$quote->color}<br>";
            $d .= 'Quoted Price: <strong>$' . number_format($quote->provide_price, 2) . '</strong><br>';
        } else {
            $d .= "Your quote for {$quote->design_name} has been updated.<br>";
            $d .= "Size: {$quote->size}<br>";
            $d .= "Color: {$quote->color}<br>";
            $d .= 'New Requoted Discounted Price: <strike>$' . number_format($quote->provide_price, 2) . '</strike>  <strong>$' . number_format($quote->discounted_price, 2) . '</strong><br>';
        }
        if (!empty($quote->estimate_time)) {
            $d .= "Please book a slot with at least {$quote->estimate_time} hours available.<br>";
        }
        if (!empty($quote->extra_request)) {
            $d .= "Note: {$quote->extra_request}<br>";
        }
        $d .= "<br><a href='{$bookingLink}' style='color: #28a745; text-decoration: none;'>Click here to book an appointment</a>.";
        return $d;
    }
}
