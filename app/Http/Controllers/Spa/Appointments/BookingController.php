<?php

namespace App\Http\Controllers\Spa\Appointments;

use App\core\customers\TattoQuoteInterface;
use App\Helper\UserHelper;
use App\Http\Controllers\Spa\SpaController;
use App\Models\Appointment;
use App\Models\ArtistData;
use App\Models\BodyPlacementMapping;
use App\Models\PaymentModel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Booking side of appointments: create / edit / copy / reschedule / cancel, available slots,
 * the customer search the form uses and the calendar feed. Replaces
 * ArtistAppointmentController (store, update, copyAppointment, processReschedule, cancel,
 * getAvailableSlots) and ArtistCalendarController (getEvents, searchCustomers,
 * searchCustomersAppointment). The Blade endpoints had no ownership checks; these do.
 */
class BookingController extends SpaController
{
    use PresentsAppointments;

    public function __construct(private AppointmentMailer $mailer, private TattoQuoteInterface $quotes)
    {
    }

    private function find(int $id): Appointment
    {
        $a = $this->artistScope(Appointment::query(), 'artist_id')->with(['artist', 'quote', 'user', 'payment'])->find($id);
        if (!$a) {
            $this->notFound('This appointment');
        }
        if (!$a->user) {
            $this->fail(409, 'NO_CUSTOMER', "This appointment's customer account no longer exists.");
        }
        return $a;
    }

    /** Artist the booking is for: the artist themself, or the chosen artist (admin / sales, in scope). */
    private function artistFor(Request $request, ?int $fallback = null): int
    {
        if ($this->role() === 'ARTIST') {
            return $this->user()->id;
        }
        $id = $request->integer('artistId') ?: $fallback;
        if (!$id) {
            throw \Illuminate\Validation\ValidationException::withMessages(['artistId' => 'Please select an artist first']);
        }
        if (!$this->canSeeArtist($id) || !User::where('id', $id)->where('type', 'artist')->exists()) {
            $this->fail(403, 'FORBIDDEN', 'You cannot book for this artist.');
        }
        return $id;
    }

    /** Same fields and rules as the Blade create / edit / copy forms (camelCase). */
    private function validateBooking(Request $request): array
    {
        return $request->validate([
            'customerId' => 'required|integer|exists:users,id',
            'designName' => 'required|string|max:255',
            'size' => 'required|string|max:191',
            'color' => 'required|string|max:191',
            'whenGetTattooed' => 'required|string|max:191',
            'placement' => 'required|string|max:2000',
            'budget' => 'required|string|max:191',
            'description' => 'required|string|max:5000',
            'date' => 'required|date_format:Y-m-d',
            'time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'estimateTime' => 'required|numeric|min:0.5|max:24',
            'depositRequired' => 'required|in:Yes,No',
            'depositAmount' => 'nullable|numeric|min:0',
            'totalQuote' => 'required|numeric|min:0',
            'paymentMethod' => 'nullable|string|max:100',
            'transactionId' => 'nullable|string|max:191',
        ], [
            'customerId.required' => 'Choose a customer.',
            'placement.required' => 'Pick at least one body placement.',
            'time.required' => 'Pick a start time.',
        ]);
    }

    /** Start / end from date + "HH:mm" + hours; rejects past times and overlaps with this artist's bookings. */
    private function slot(string $date, string $time, float $hours, int $artistId, ?int $ignoreId = null): array
    {
        $start = Carbon::parse("{$date} {$time}", self::TZ);
        $end = $start->copy()->addMinutes((int) round($hours * 60));
        if ($start->lt(now(self::TZ)->startOfHour())) {
            throw \Illuminate\Validation\ValidationException::withMessages(['time' => 'That time has already passed. Pick a later slot.']);
        }
        $clash = Appointment::where('artist_id', $artistId)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereNotIn('appointment_status', ['CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED'])
            ->where('start_datetime', '<', $end->format('Y-m-d H:i:s'))
            ->where('end_datetime', '>', $start->format('Y-m-d H:i:s'))
            ->exists();
        if ($clash) {
            throw \Illuminate\Validation\ValidationException::withMessages(['time' => 'That time overlaps another booking. Pick another slot.']);
        }
        return [$start, $end];
    }

    private function identifier(): string
    {
        do {
            $id = Str::random(12);
        } while (Appointment::where('appointment_identifier', $id)->exists());
        return $id;
    }

    private function quoteData(array $v, int $artistId, string $type): array
    {
        return [
            'user_id' => $v['customerId'],
            'artist_id' => $artistId,
            'design_name' => $v['designName'],
            'size' => $v['size'],
            'color' => $v['color'],
            'when_get_tattooed' => $v['whenGetTattooed'],
            'front_back_view' => $v['placement'],
            'budget' => $v['budget'],
            'description' => $v['description'],
            'provide_price' => $v['totalQuote'],
            'deposit_required' => $v['depositRequired'],
            'deposit_amount' => $v['depositRequired'] === 'Yes' ? ($v['depositAmount'] ?? 0) : 0,
            'estimate_time' => $v['estimateTime'],
            'booking_identifier' => Str::random(12),
            'status' => 'AppointmentBooked',
            'quote_type' => $type,
            'created_at' => now(self::TZ),
            'updated_at' => now(self::TZ),
        ];
    }

    /** Creates quote + CONFIRMED appointment; `$type` is the quote_type the Blade code used ('1' create, 0 copy). */
    private function book(array $v, int $artistId, $type, Carbon $start, Carbon $end): Appointment
    {
        return DB::transaction(function () use ($v, $artistId, $type, $start, $end) {
            $quote = $this->quotes->storeTattoQuoteData($this->quoteData($v, $artistId, (string) $type));
            $a = new Appointment([
                'artist_id' => $artistId,
                'user_id' => $v['customerId'],
                'quote_id' => $quote->id,
                'design_name' => $v['designName'],
                'start_datetime' => $start->format('Y-m-d H:i:s'),
                'end_datetime' => $end->format('Y-m-d H:i:s'),
                'total_quote' => $v['totalQuote'],
                'deposit_required' => $v['depositRequired'],
                'deposit_amount' => $v['depositRequired'] === 'Yes' ? ($v['depositAmount'] ?? 0) : 0,
                'appointment_status' => 'CONFIRMED',
                'appointment_identifier' => $this->identifier(),
                'payment_method' => $v['paymentMethod'] ?: 'Zelle',
                'transaction_id' => $v['transactionId'] ?? null,
            ]);
            $a->created_at = now(self::TZ);
            $a->updated_at = now(self::TZ);
            $a->save();
            return $a;
        });
    }

    private function ensureCustomer(int $id): void
    {
        if (!User::where('id', $id)->where('type', 'customer')->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['customerId' => 'Choose a customer account.']);
        }
    }

    /** ArtistAppointmentController@store */
    public function store(Request $request): JsonResponse
    {
        $v = $this->validateBooking($request);
        $artistId = $this->artistFor($request);
        $this->ensureCustomer($v['customerId']);
        [$start, $end] = $this->slot($v['date'], $v['time'], (float) $v['estimateTime'], $artistId);

        $a = $this->book($v, $artistId, '1', $start, $end);
        $a->load('user', 'artist', 'quote');
        $this->mailer->quoteToArtist($a->quote);
        $this->mailer->confirmedToCustomer($a);
        $this->mailer->confirmedToArtist($a);
        UserHelper::convertToCustomer($a);

        return response()->json(['ok' => true, 'message' => 'Appointment created successfully!', 'appointment' => ['id' => $a->id]], 201);
    }

    /** ArtistAppointmentController@copyAppointment (+ recordCopyDepositPayment). */
    public function copy(Request $request, int $id): JsonResponse
    {
        $original = $this->find($id);
        $v = $this->validateBooking($request);
        $artistId = $this->role() === 'ARTIST' ? $this->user()->id : $this->artistFor($request, $original->artist_id);
        $this->ensureCustomer($v['customerId']);
        [$start, $end] = $this->slot($v['date'], $v['time'], (float) $v['estimateTime'], $artistId);

        $a = $this->book($v, $artistId, 0, $start, $end);
        $a->load('user', 'artist', 'quote');
        $this->mailer->quoteToArtist($a->quote);
        $this->recordCopyDeposit($v, $a);
        $this->mailer->confirmedToCustomer($a);
        $this->mailer->confirmedToArtist($a);
        UserHelper::convertToCustomer($a);

        return response()->json(['ok' => true, 'message' => 'Appointment copied successfully!', 'appointment' => ['id' => $a->id]], 201);
    }

    /** Deposit taken in the Copy form is recorded as the appointment's payment right away. */
    private function recordCopyDeposit(array $v, Appointment $appointment): void
    {
        $deposit = (float) ($v['depositAmount'] ?? 0);
        if ($v['depositRequired'] !== 'Yes' || $deposit <= 0 || empty($v['paymentMethod'])) {
            return;
        }
        try {
            $method = $v['paymentMethod'];
            $price = (float) $v['totalQuote'];
            $artistData = ArtistData::where('artist_id', $appointment->artist_id)->first();
            $shop = $artistData ? (float) $artistData->shop_percentage : 0;
            $fees = 0;
            if (strtolower($method) === 'cc' && $artistData) {
                $fees = match ((int) $artistData->cc_fees) {
                    2 => round($deposit * ($artistData->cc_fees_percentage / 100) * ($artistData->shop_percentage / 100), 2),
                    3 => round($deposit * ($artistData->cc_fees_percentage / 100), 2),
                    default => 0,
                };
            }
            $placementId = null;
            if ($appointment->quote?->front_back_view) {
                $placementId = BodyPlacementMapping::whereIn('body_placement_value', array_map('trim', explode(',', $appointment->quote->front_back_view)))->value('placement_id');
            }

            $p = new PaymentModel();
            $p->user_id = $this->role() === 'ARTIST' ? $this->user()->id : $appointment->artist_id;
            $p->artist_id = $appointment->artist_id;
            $p->customer_id = $appointment->user_id;
            $p->customers_name = $appointment->user->name ?? '';
            $p->design = $appointment->design_name;
            $p->placement = $placementId;
            $p->price = $price;
            $p->deposit_total = $deposit;
            $p->tips = 0;
            $p->tip_reimbursed = 0;
            $p->tip_cc_fees = 0;
            $p->fees = $fees;
            $p->total_due = max(0, round($price - $deposit, 2));
            $p->shop_percentage = round($deposit * $shop / 100, 2);
            $p->artist_percentage = round($deposit * (100 - $shop) / 100, 2);
            $p->payment_method = $method;
            $p->bill_image = '';
            $p->isarchive = 0;
            $p->notes = !empty($v['transactionId']) ? 'Transaction ID: ' . $v['transactionId'] : null;
            $p->date = now(self::TZ)->format('Y-m-d');
            $p->appointment_id = $appointment->id;
            $p->quote_id = $appointment->quote_id;
            $p->deposit_log = json_encode([[
                'date' => now(self::TZ)->toDateTimeString(),
                'amount' => $deposit,
                'method' => $method,
                'reimbursed' => 0,
            ]]);
            $p->save();
        } catch (\Throwable $e) {
            Log::error("SPA copy appointment #{$appointment->id}: deposit payment not recorded - " . $e->getMessage());
        }
    }

    /** ArtistAppointmentController@update: full edit, status becomes RESCHEDULED, customer + artist emailed. */
    public function update(Request $request, int $id): JsonResponse
    {
        $a = $this->find($id);
        if (in_array($a->appointment_status, self::CLOSED, true)) {
            $this->fail(409, 'CLOSED', 'Cancelled appointments cannot be edited.');
        }
        $v = $this->validateBooking($request);
        $artistId = $this->role() === 'ARTIST' ? $a->artist_id : $this->artistFor($request, $a->artist_id);
        $this->ensureCustomer($v['customerId']);
        [$start, $end] = $this->slot($v['date'], $v['time'], (float) $v['estimateTime'], $artistId, $a->id);

        DB::transaction(function () use ($a, $v, $artistId, $start, $end) {
            $a->quote?->update([
                'artist_id' => $artistId,
                'design_name' => $v['designName'],
                'size' => $v['size'],
                'color' => $v['color'],
                'when_get_tattooed' => $v['whenGetTattooed'],
                'front_back_view' => $v['placement'],
                'budget' => $v['budget'],
                'description' => $v['description'],
                'provide_price' => $v['totalQuote'],
                'deposit_required' => $v['depositRequired'],
                'deposit_amount' => $v['depositRequired'] === 'Yes' ? ($v['depositAmount'] ?? 0) : 0,
                'estimate_time' => $v['estimateTime'],
            ]);
            $a->update([
                'user_id' => $v['customerId'],
                'artist_id' => $artistId,
                'design_name' => $v['designName'],
                'old_start_datetime' => $a->start_datetime,
                'old_end_datetime' => $a->end_datetime,
                'start_datetime' => $start->format('Y-m-d H:i:s'),
                'end_datetime' => $end->format('Y-m-d H:i:s'),
                'total_quote' => $v['totalQuote'],
                'deposit_required' => $v['depositRequired'],
                'deposit_amount' => $v['depositRequired'] === 'Yes' ? ($v['depositAmount'] ?? 0) : 0,
                'appointment_status' => 'RESCHEDULED',
                'payment_method' => $v['paymentMethod'] ?: 'Zelle',
                'transaction_id' => $v['transactionId'] ?? null,
            ]);
        });

        $a->refresh()->load('user', 'artist', 'quote');
        $this->mailer->rescheduledToCustomer($a);
        $this->mailer->rescheduledToArtist($a);
        return $this->ok(['message' => 'Appointment updated successfully!']);
    }

    /** ArtistAppointmentController@processReschedule: new date / time, length from the quote estimate. */
    public function reschedule(Request $request, int $id): JsonResponse
    {
        $v = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'reason' => 'nullable|string|max:500',
        ], ['time.required' => 'Pick a time slot.']);
        $a = $this->find($id);
        if (in_array($a->appointment_status, self::CLOSED, true)) {
            $this->fail(409, 'CLOSED', 'Cancelled appointments cannot be rescheduled.');
        }
        $hours = $this->durationOf($a);
        [$start, $end] = $this->slot($v['date'], $v['time'], $hours, $a->artist_id, $a->id);

        $a->update([
            'old_start_datetime' => $a->start_datetime,
            'old_end_datetime' => $a->end_datetime,
            'start_datetime' => $start->format('Y-m-d H:i:s'),
            'end_datetime' => $end->format('Y-m-d H:i:s'),
            'appointment_status' => 'RESCHEDULED',
            'reason' => $v['reason'] ?? null,
        ]);
        $a->refresh()->load('user', 'artist', 'quote');
        $this->mailer->rescheduleNotice($a);
        return $this->ok(['message' => 'Appointment rescheduled successfully!']);
    }

    /** Session length: the quote estimate (as Blade), else the current booking length. */
    private function durationOf(Appointment $a): float
    {
        $est = (float) ($a->quote->estimate_time ?? 0);
        if ($est >= 0.5) {
            return $est;
        }
        if ($a->start_datetime && $a->end_datetime) {
            return max(0.5, $a->start_datetime->diffInMinutes($a->end_datetime) / 60);
        }
        return 1;
    }

    /** ArtistAppointmentController@cancel */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $v = $request->validate(['reason' => 'nullable|string|max:1000']);
        $a = $this->find($id);
        if (in_array($a->appointment_status, self::CLOSED, true)) {
            $this->fail(409, 'CLOSED', 'This appointment is already cancelled.');
        }
        $a->appointment_status = 'CANCELLED';
        $a->reason = $v['reason'] ?? null;
        $a->save();
        $this->mailer->cancelledToCustomer($a);
        $this->mailer->cancelledToArtist($a);
        return $this->ok(['message' => 'Appointment cancelled successfully!']);
    }

    /**
     * ArtistAppointmentController@getAvailableSlots / getTimeSlotsForDate: hourly starts inside the
     * artist's timetable for that weekday, a session must end by closing, overlaps with live bookings
     * are disabled. Also: past times today are disabled, and the appointment being moved is ignored.
     */
    public function slots(Request $request): JsonResponse
    {
        $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'duration' => 'required|numeric|min:0.5|max:24',
            'excludeId' => 'nullable|integer',
        ]);
        $artistId = $this->role() === 'ARTIST' ? $this->user()->id : $request->integer('artistId');
        if (!$artistId || !$this->canSeeArtist($artistId)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['artistId' => 'Please select an artist first']);
        }
        return response()->json($this->slotsFor($request->query('date'), $artistId, (float) $request->query('duration'), $request->integer('excludeId') ?: null));
    }

    private const DAY_COLS = ['sunday' => 'sunday', 'monday' => 'monday', 'tuesday' => 'tuesday', 'wednesday' => 'wednesday', 'thursday' => 'thrusday', 'friday' => 'friday', 'saturday' => 'saterday'];

    /** Artist timetable per weekday: { monday: {from, to} | null, … } (null = closed), or null when none is set. */
    private function hoursOf(int $artistId): ?array
    {
        $t = User::find($artistId)?->timeData;
        if (!$t) {
            return null;
        }
        $out = [];
        foreach (self::DAY_COLS as $day => $col) {
            $from = $t->{$col . '_from'};
            $to = $t->{$col . '_to'};
            $out[$day] = (!$from || !$to || $from === '00:00' || $to === '00:00') ? null : ['from' => substr($from, 0, 5), 'to' => substr($to, 0, 5)];
        }
        return $out;
    }

    private function slotsFor(string $date, int $artistId, float $hours, ?int $excludeId): array
    {
        $day = Carbon::parse($date, self::TZ);
        $table = $this->hoursOf($artistId);
        $wh = $table[strtolower($day->format('l'))] ?? null;
        if (!$table || !$wh) {
            return ['closed' => true, 'noTimetable' => !$table, 'hours' => null, 'slots' => []];
        }

        $booked = Appointment::where('artist_id', $artistId)
            ->whereDate('start_datetime', $day->format('Y-m-d'))
            ->whereNotIn('appointment_status', ['CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED'])
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->get(['start_datetime', 'end_datetime'])
            // Blade compares whole hours (h:00) on both sides.
            ->map(fn ($b) => [
                Carbon::parse($day->format('Y-m-d') . ' ' . Carbon::parse($b->start_datetime)->format('H:00'), self::TZ),
                Carbon::parse($day->format('Y-m-d') . ' ' . Carbon::parse($b->end_datetime)->format('H:00'), self::TZ),
            ]);

        $close = Carbon::parse($day->format('Y-m-d') . ' ' . $wh['to'], self::TZ);
        $now = now(self::TZ);
        $slots = [];
        for ($t = Carbon::parse($day->format('Y-m-d') . ' ' . $wh['from'], self::TZ); $t->lte($close); $t->addHour()) {
            $s = Carbon::parse($day->format('Y-m-d') . ' ' . $t->format('H:00'), self::TZ);
            $e = $s->copy()->addMinutes((int) round($hours * 60));
            if ($e->gt($close)) {
                continue;
            }
            $taken = $booked->contains(fn ($r) => $s->lt($r[1]) && $e->gt($r[0]));
            $past = $s->lt($now);
            $slots[$s->format('H:i')] = [
                'time' => $s->format('H:i'),
                'label' => $s->format('g:i A'),
                'available' => !$taken && !$past,
                'reason' => $taken ? 'booked' : ($past ? 'past' : null),
            ];
        }
        return ['closed' => false, 'noTimetable' => false, 'hours' => $wh, 'slots' => array_values($slots)];
    }

    /**
     * Customer search for the booking form and the calendar filter (ArtistCalendarController@searchCustomers):
     * admin → all customers; artist → created by them or with an appointment / quote with them;
     * sales → the same for themselves and their artists. `withAppointments=1` = only customers
     * with an appointment in scope (searchCustomersAppointment).
     */
    public function customers(Request $request): JsonResponse
    {
        $s = trim((string) $request->query('q', ''));
        $role = $this->role();
        $query = User::where('type', 'customer');

        if ($role !== 'ADMIN') {
            $ids = $role === 'SALES'
                ? User::where('type', 'artist')->where('created_by', $this->user()->id)->pluck('id')->push($this->user()->id)->all()
                : [$this->user()->id];
            if ($request->boolean('withAppointments')) {
                $query->whereHas('appointments', fn ($q) => $q->whereIn('artist_id', $ids));
            } else {
                $query->where(fn ($w) => $w->whereIn('created_by', $ids)
                    ->orWhereHas('appointments', fn ($q) => $q->whereIn('artist_id', $ids))
                    ->orWhereHas('quotes', fn ($q) => $q->whereIn('artist_id', $ids)));
            }
        } elseif ($request->boolean('withAppointments')) {
            $query->whereHas('appointments');
        }

        $query->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")));
        $rows = $query->orderBy('name')->limit(25)->get(['id', 'name', 'email', 'phone']);
        return response()->json($rows->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone ?: null])->values());
    }

    /** Calendar feed (ArtistCalendarController@getEvents) + the artist's hours when one artist is shown. */
    public function events(Request $request): JsonResponse
    {
        $request->validate(['from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from']);
        $from = $request->query('from') . ' 00:00:00';
        $to = $request->query('to') . ' 23:59:59';
        if (Carbon::parse($from)->diffInDays(Carbon::parse($to)) > 62) {
            $this->fail(422, 'RANGE', 'Pick a shorter date range.');
        }

        $query = $this->artistScope(Appointment::query(), 'artist_id', $request)
            ->with(['user', 'artist', 'quote'])
            ->where('isarchive', 0)
            ->whereHas('user')
            ->where(fn ($q) => $q->whereBetween('start_datetime', [$from, $to])
                ->orWhereBetween('end_datetime', [$from, $to])
                ->orWhere(fn ($w) => $w->where('start_datetime', '<', $from)->where('end_datetime', '>', $to)))
            ->when($request->integer('customerId'), fn ($q, $c) => $q->where('user_id', $c))
            ->orderBy('start_datetime');

        $events = $query->limit(1000)->get()->map(fn (Appointment $a) => [
            'id' => $a->id,
            'identifier' => $a->appointment_identifier,
            'status' => $a->appointment_status,
            'designName' => $a->quote->design_name ?? $a->design_name,
            'startAt' => $this->stamp($a->start_datetime),
            'endAt' => $this->stamp($a->end_datetime),
            'day' => $this->day($a->start_datetime),
            'totalQuote' => $a->total_quote !== null ? (float) $a->total_quote : null,
            'customer' => ['id' => $a->user->id, 'name' => $a->user->name],
            'artist' => $a->artist ? ['id' => $a->artist->id, 'name' => $a->artist->name] : null,
        ])->values();

        $artistId = $this->role() === 'ARTIST' ? $this->user()->id : ($request->integer('artistId') ?: null);
        return response()->json([
            'events' => $events,
            'artistId' => $artistId,
            'hours' => $artistId && $this->canSeeArtist($artistId) ? $this->hoursOf($artistId) : null,
        ]);
    }
}
