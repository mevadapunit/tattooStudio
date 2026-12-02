<?php

namespace App\Http\Controllers\Spa\Appointments;

use App\Domain\Bookings\Actions\MarkTattooDone;
use App\Domain\Bookings\Actions\SendAppointmentConsent;
use App\Domain\Bookings\Services\CsvExport;
use App\Domain\Bookings\Exceptions\BookingConflict;
use App\Helper\UserHelper;
use App\Http\Requests\Spa\Bookings\MarkDoneRequest;
use App\Http\Controllers\Spa\SpaController;
use App\Models\Appointment;
use App\Models\ArtistData;
use App\Models\BodyPlacementMapping;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Appointments list / detail / status for admin (all), sales (their artists), artist and front desk.
 * Replaces DashboardController@getAppointment, getAppointmentArchives, appointmentArchiveMove,
 * deleteAppointment, updateAppointmentStatus, submitRefundTransactionId, exportIcs,
 * getAppointmentsByEmail and ArtistAppointmentController@getDetails. Every query is limited to
 * the artists the user may see (the Blade delete / status / export endpoints were not).
 */
class AppointmentController extends SpaController
{
    use PresentsAppointments;

    public function __construct(private AppointmentMailer $mailer)
    {
    }

    /** Base query: scoped to the user's artists, with the list filters applied. */
    private function filtered(Request $request): Builder
    {
        $query = $this->artistScope(Appointment::query(), 'appointments.artist_id', $request);
        $from = $this->parseDay($request->query('from'));
        $to = $this->parseDay($request->query('to'));

        // Same date-range rule as the Blade list.
        if ($from && $to) {
            $query->where(fn ($q) => $q->whereBetween('start_datetime', [$from, $to])
                ->orWhereBetween('end_datetime', [$from, $to])
                ->orWhere(fn ($w) => $w->where('start_datetime', '<=', $from)->where('end_datetime', '>=', $to)));
        } elseif ($from) {
            $query->whereDate('start_datetime', '>=', $from);
        } elseif ($to) {
            $query->whereDate('end_datetime', '<=', $to);
        }

        $query->when($request->query('design'), fn ($q, $d) => $q->where('design_name', 'like', '%' . $d . '%'));
        $query->when(trim((string) $request->query('q')), function ($q, $s) {
            $s = ltrim($s, '#');
            $q->where(fn ($w) => $w->where('design_name', 'like', "%{$s}%")
                ->orWhere('appointment_identifier', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")));
        });
        return $query;
    }

    private function parseDay($v): ?string
    {
        if (!$v || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v)) {
            return null;
        }
        return $v;
    }

    private function applyStatus(Builder $query, string $tab): Builder
    {
        if (isset(self::GROUPS[$tab])) {
            $query->whereIn('appointment_status', self::GROUPS[$tab]);
        } elseif ($tab === 'upcoming') {
            $query->where('start_datetime', '>=', now(self::TZ)->format('Y-m-d H:i:s'))->whereNotIn('appointment_status', self::CLOSED);
        }
        return $query;
    }

    public function index(Request $request): JsonResponse
    {
        $archived = $request->query('archived') === '1' ? 1 : 0;
        $base = $this->filtered($request)->where('isarchive', $archived);

        $counts = ['all' => (clone $base)->count()];
        foreach (['upcoming', 'deposit', 'confirmed', 'cancelled'] as $tab) {
            $counts[$tab] = $this->applyStatus(clone $base, $tab)->count();
        }

        $query = $this->applyStatus($base->with('user', 'artist', 'payment', 'quote:id,quote_type,link_send_status'), (string) $request->query('status', 'all'));
        $page = $this->paginate($query, $request, ['id' => 'appointments.id', 'startAt' => 'start_datetime', 'totalQuote' => 'total_quote', 'status' => 'appointment_status'], null, '-id');
        $items = collect($page['data']);
        $forms = $this->consentForms($items);
        $page['data'] = $items->map(fn (Appointment $a) => $this->appointmentRow($a, $forms))->values();

        return response()->json($page + ['counts' => $counts]);
    }

    /** CSV of the current list (the ICS feed is export.ics). */
    public function tableExport(Request $request, CsvExport $csv): StreamedResponse
    {
        $archived = $request->query('archived') === '1' ? 1 : 0;
        $query = $this->applyStatus($this->filtered($request)->where('isarchive', $archived), (string) $request->query('status', 'all'))
            ->with('user', 'artist', 'quote:id,quote_type,link_send_status')->orderByDesc('start_datetime');
        $all = $query->limit(5000)->get();
        $forms = $this->consentForms($all);
        $rows = $all->map(function (Appointment $a) use ($forms) {
            $r = $this->appointmentRow($a, $forms);

            return [
                'id' => '#' . $r['identifier'],
                'customer' => $r['customer']['name'] ?? null,
                'email' => $r['customer']['email'] ?? null,
                'status' => $r['status'],
                'start' => $r['startAt'] ? str_replace('T', ' ', $r['startAt']) : 'Not scheduled',
                'end' => $r['endAt'] ? str_replace('T', ' ', $r['endAt']) : null,
                'design' => $r['designName'],
                'artist' => $r['artist']['name'] ?? null,
                'quoted' => $r['totalQuote'],
                'deposit' => $r['depositRequired'] ? $r['depositAmount'] : null,
                'medical' => $r['consent']['submitted'] ? 'Submitted' : 'Pending',
            ];
        });

        return $csv->download('appointments-' . now(self::TZ)->format('Y-m-d') . '.csv', [
            'id' => 'Appointment ID', 'customer' => 'Customer', 'email' => 'Email', 'status' => 'Status', 'start' => 'Start', 'end' => 'End',
            'design' => 'Design', 'artist' => 'Artist', 'quoted' => 'Quoted', 'deposit' => 'Deposit', 'medical' => 'Medical form',
        ], $rows);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json($this->appointmentDetail($this->find($id)));
    }

    /** "Tattoo done" / undo: emails the customer a review link the first time. */
    public function done(MarkDoneRequest $request, MarkTattooDone $action, int $id): JsonResponse
    {
        $appointment = $this->find($id);
        try {
            $message = $action->handle($appointment, $request->done());
        } catch (BookingConflict $e) {
            $this->fail(409, 'CONFLICT', $e->getMessage());
        }

        return response()->json(['appointment' => $this->appointmentDetail($this->find($id)), 'message' => $message]);
    }

    /** One appointment the user may act on (404 otherwise). */
    private function find(int $id): Appointment
    {
        $a = $this->artistScope(Appointment::query(), 'artist_id')
            ->with(['artist', 'quote', 'user', 'payment'])->find($id);
        if (!$a) {
            $this->notFound('This appointment');
        }
        if (!$a->user) {
            $this->fail(409, 'NO_CUSTOMER', "This appointment's customer account no longer exists.");
        }
        return $a;
    }

    /** Design names for the filter (appointments in scope). */
    public function designNames(Request $request): JsonResponse
    {
        $names = $this->artistScope(Appointment::query(), 'artist_id', $request)
            ->whereNotNull('design_name')->where('design_name', '!=', '')
            ->distinct()->orderBy('design_name')->limit(500)->pluck('design_name');
        return response()->json($names);
    }

    /** Booking form lookups: artists in scope, the artist's payment methods, body placements. */
    public function formOptions(Request $request): JsonResponse
    {
        $artists = null;
        if (in_array($this->role(), ['ADMIN', 'SALES'], true)) {
            $artists = User::where('type', 'artist')->whereNotIn('id', [1])
                ->when($this->role() === 'SALES', fn ($q) => $q->where('created_by', $this->user()->id))
                ->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values();
        }

        $artistId = $this->role() === 'ARTIST' ? $this->user()->id : ($request->integer('artistId') ?: null);
        $methods = ['Zelle'];
        if ($artistId && $this->canSeeArtist($artistId)) {
            $saved = ArtistData::where('artist_id', $artistId)->value('payment_method');
            if ($saved) {
                $methods = array_values(array_filter(array_map('trim', explode(',', $saved))));
                if (!in_array('Zelle', $methods, true)) {
                    array_unshift($methods, 'Zelle');
                }
            }
        }

        return response()->json([
            'artists' => $artists,
            'paymentMethods' => $methods,
            'placements' => BodyPlacementMapping::orderBy('id')->get(['body_placement_name', 'body_placement_value'])
                ->map(fn ($p) => ['value' => $p->body_placement_value, 'label' => $p->body_placement_name])->values(),
        ]);
    }

    /** Move to the archive / restore. `ids` limited to appointments in scope. */
    public function archive(Request $request): JsonResponse
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:500', 'ids.*' => 'integer', 'archived' => 'required|boolean']);
        $n = $this->artistScope(Appointment::query(), 'artist_id')->whereIn('id', $data['ids'])->update(['isarchive' => $data['archived'] ? 1 : 0]);
        $what = $n === 1 ? 'Appointment' : "{$n} appointments";
        return $this->ok(['updated' => $n, 'message' => $data['archived'] ? "{$what} moved to the archive" : "{$what} restored"]);
    }

    public function destroy(int $id): JsonResponse
    {
        $a = $this->artistScope(Appointment::query(), 'artist_id')->find($id) ?? $this->notFound('This appointment');
        $a->delete();
        return $this->ok(['message' => 'Appointment deleted']);
    }

    /**
     * Deposit decision from the Manage modal (updateAppointmentStatus with DEPOSIT_VERIFIED or
     * DEPOSIT_VERIFICATION_FAILED): same saves, emails, deposit slip and customer conversion.
     */
    public function deposit(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'decision' => 'required|in:verify,reject',
            'reason' => 'nullable|string|max:2000|required_if:decision,reject',
        ], ['reason.required_if' => 'Please provide a reason for rejection.']);
        $a = $this->find($id);
        if (!in_array($a->appointment_status, self::DECIDABLE, true)) {
            $this->fail(409, 'NOT_DECIDABLE', 'This appointment is not waiting for a deposit decision.');
        }

        if ($data['decision'] === 'reject') {
            $a->appointment_status = 'DEPOSIT_VERIFICATION_FAILED';
            $a->reason = $data['reason'];
            $a->save();
            $this->mailer->depositRejected($a, $data['reason']);
            return $this->ok(['message' => 'Deposit status updated to Deposit Verification Failed']);
        }

        $a->appointment_status = 'DEPOSIT_VERIFIED';
        $a->save();
        $a->appointment_status = 'CONFIRMED';
        $a->reason = null;
        $a->save();
        $this->mailer->depositVerified($a);
        $this->mailer->confirmedToArtist($a);
        try {
            $this->mailer->createDepositSlip($a, $this->user()->id);
        } catch (\Throwable $e) {
            Log::error("SPA appointments: deposit slip for #{$a->id} not created - " . $e->getMessage());
        }
        UserHelper::convertToCustomer($a);
        return $this->ok(['message' => 'Deposit status updated to Deposit Verified']);
    }

    /** Refund transaction entry (REFUND_INITIATED → email → REFUND_COMPLETED, as in the Blade code). */
    public function refund(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['refundedTransactionId' => 'required|string|max:191'], ['refundedTransactionId.required' => 'Refund transaction ID is required']);
        $a = $this->find($id);
        if (!in_array($a->appointment_status, ['CANCELLED', 'CANCELLATION_REQUESTED'], true)) {
            $this->fail(409, 'NOT_REFUNDABLE', 'Only cancelled appointments can be refunded.');
        }
        $a->refunded_transaction_id = $data['refundedTransactionId'];
        $a->appointment_status = 'REFUND_INITIATED';
        $a->save();
        $this->mailer->refundInitiated($a);
        $a->appointment_status = 'REFUND_COMPLETED';
        $a->save();
        return $this->ok(['message' => 'Refund recorded and the customer was emailed']);
    }

    /** Medical history / consent form link (PaymentController@sendConsentEmail for this appointment). */
    public function consent(SendAppointmentConsent $action, int $id): JsonResponse
    {
        $a = $this->find($id);
        if (!$a->artist) {
            $this->fail(409, 'NO_ARTIST', "This appointment's artist account no longer exists.");
        }
        try {
            return $this->ok(['message' => $action->handle($a)]);
        } catch (BookingConflict $e) {
            $this->fail(409, 'CONFLICT', $e->getMessage());
        }
    }

    /** Upcoming appointments of a customer by email (DashboardController@getAppointmentsByEmail), scoped. */
    public function byEmail(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email']);
        $user = User::where('email', $request->query('email'))->first();
        if (!$user) {
            return response()->json([]);
        }
        $rows = $this->artistScope(Appointment::where('user_id', $user->id), 'artist_id')
            ->whereHas('quote', fn ($q) => $q->whereIn('link_send_status', [0, 1])->whereNull('pdf_path'))
            ->where('start_datetime', '>=', now(self::TZ))
            ->orderBy('start_datetime')
            ->get(['id', 'quote_id', 'appointment_identifier', 'design_name', 'start_datetime', 'user_id', 'artist_id']);
        return response()->json($rows->map(fn ($a) => [
            'id' => $a->id,
            'quoteId' => $a->quote_id,
            'identifier' => $a->appointment_identifier,
            'designName' => $a->design_name,
            'startAt' => $this->stamp($a->start_datetime),
            'artistId' => $a->artist_id,
        ]));
    }

    /** .ics of the (non-archived) appointments matching the list filters (DashboardController@exportIcs). */
    public function exportIcs(Request $request): Response
    {
        $appointments = $this->filtered($request)->with(['user', 'artist'])->where('isarchive', 0)
            ->orderBy('start_datetime', 'DESC')->limit(5000)->get();

        $statusMap = [
            'BOOKED_DEPOSIT_REQUIRED' => 'New Booking (Deposit)',
            'DEPOSIT_SUBMITTED' => 'Deposit Submitted',
            'DEPOSIT_VERIFICATION_FAILED' => 'Deposit Verification Failed',
            'DEPOSIT_VERIFIED' => 'Deposit Verified',
            'BOOKED_NO_DEPOSIT' => 'New Booking (No Deposit)',
            'CONFIRMED' => 'Confirmed Booking',
            'RESCHEDULE_REQUESTED' => 'Reschedule Requested',
            'RESCHEDULED' => 'Rescheduled Booking',
            'CANCELLATION_REQUESTED' => 'Cancellation Requested',
            'CANCELLED' => 'Booking Cancelled',
            'REFUND_INITIATED' => 'Refund Initiated',
            'REFUND_COMPLETED' => 'Refund Completed',
        ];
        $tz = config('app.timezone', 'UTC');
        $esc = fn ($v) => str_replace(["\r", "\n", ',', ';'], [' ', ' ', '\\,', '\\;'], (string) $v);

        $ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//YourApp//Appointments//EN\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\n";
        foreach ($appointments as $a) {
            $start = $a->start_datetime ? Carbon::parse($a->start_datetime)->timezone(self::TZ) : Carbon::now(self::TZ);
            $end = $a->end_datetime ? Carbon::parse($a->end_datetime)->timezone(self::TZ) : $start->copy()->addHour();
            $status = $statusMap[$a->appointment_status] ?? $a->appointment_status;
            $ics .= "BEGIN:VEVENT\r\n";
            $ics .= "UID:appointment-{$a->id}@yourapp.com\r\n";
            $ics .= 'DTSTAMP:' . now()->setTimezone($tz)->format('Ymd\THis\Z') . "\r\n";
            $ics .= "DTSTART;TZID={$tz}:" . $start->copy()->setTimezone($tz)->format('Ymd\THis') . "\r\n";
            $ics .= "DTEND;TZID={$tz}:" . $end->copy()->setTimezone($tz)->format('Ymd\THis') . "\r\n";
            $ics .= 'SUMMARY:Appointment - ' . $esc($a->design_name) . "\r\n";
            $ics .= 'DESCRIPTION:Customer: ' . $esc(optional($a->user)->name) . '\\n'
                . 'Email: ' . $esc(optional($a->user)->email) . '\\n'
                . 'Phone: ' . $esc(optional($a->user)->phone) . '\\n'
                . 'Artist: ' . $esc(optional($a->artist)->name) . '\\n'
                . 'Quote: ' . $esc($a->total_quote) . '\\n'
                . 'Start: ' . $start->copy()->setTimezone($tz)->format('m/d/Y h:i A') . '\\n'
                . 'End: ' . $end->copy()->setTimezone($tz)->format('m/d/Y h:i A') . '\\n'
                . 'Appointment Status: ' . $esc($status) . "\r\n";
            $ics .= "LOCATION:Tattoo Studio\r\nSTATUS:CONFIRMED\r\nEND:VEVENT\r\n";
        }
        $ics .= 'END:VCALENDAR';

        return response($ics)
            ->header('Content-Type', 'text/calendar; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename=appointments.ics');
    }
}
