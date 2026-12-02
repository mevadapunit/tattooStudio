<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Customer;

use App\Domain\Customer\Actions\AttachDepositReceipt;
use App\Domain\Customer\Actions\CancelAppointment;
use App\Domain\Customer\Actions\ConfirmAppointment;
use App\Domain\Customer\Actions\RescheduleAppointment;
use App\Domain\Customer\Actions\SubmitDeposit;
use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Domain\Customer\Queries\AppointmentListQuery;
use App\Domain\Customer\Queries\CustomerRecords;
use App\Domain\Customer\Services\AppointmentCalendar;
use App\Domain\Customer\Services\QuotePricing;
use App\Domain\Customer\Services\SlotFinder;
use App\Domain\Customer\Support\ShopTime;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Customer\BookSlotRequest;
use App\Http\Requests\Spa\Customer\CancelAppointmentRequest;
use App\Http\Requests\Spa\Customer\CustomerRequest;
use App\Http\Requests\Spa\Customer\DepositReceiptRequest;
use App\Http\Requests\Spa\Customer\ListAppointmentsRequest;
use App\Http\Requests\Spa\Customer\SlotsRequest;
use App\Http\Requests\Spa\Customer\SubmitDepositRequest;
use App\Http\Resources\Spa\Customer\AppointmentDetailResource;
use App\Http\Resources\Spa\Customer\AppointmentResource;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** My appointments and the booking actions: deposit, reschedule, cancel, confirm, calendar export. */
final class AppointmentController extends SpaController
{
    public function __construct(
        private readonly AppointmentListQuery $list,
        private readonly CustomerRecords $records,
    ) {}

    public function index(ListAppointmentsRequest $request): JsonResponse
    {
        return response()->json($this->paginate(
            $this->list->build($request->customerId(), $request->filters()),
            $request,
            ['id' => 'id', 'startAt' => 'start_datetime', 'createdAt' => 'created_at'],
            fn (Appointment $a): array => (new AppointmentResource($a))->resolve($request),
            '-id',
        ));
    }

    public function counts(CustomerRequest $request): JsonResponse
    {
        return response()->json($this->list->counts($request->customerId()));
    }

    public function designs(CustomerRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->list->designs($request->customerId())]);
    }

    /** ICS export with the list filters. */
    public function exportIcs(ListAppointmentsRequest $request, AppointmentCalendar $calendar): Response
    {
        $rows = $this->list->build($request->customerId(), $request->filters())->whereNotNull('start_datetime')->orderByDesc('start_datetime')->limit(1000)->get();
        if ($rows->isEmpty()) {
            throw CustomerRuleViolation::badRequest('No appointments found for export.');
        }

        return $calendar->download($rows, 'tattoome-appointments.ics');
    }

    public function show(CustomerRequest $request, string $ref): JsonResponse
    {
        return response()->json((new AppointmentDetailResource($this->records->appointment($request->customerId(), $ref)))->resolve($request));
    }

    /** "Add to calendar" for one appointment. */
    public function ics(CustomerRequest $request, string $ref, AppointmentCalendar $calendar): Response
    {
        $a = $this->records->appointment($request->customerId(), $ref);
        if (! $a->start_datetime) {
            throw CustomerRuleViolation::badRequest('This appointment has no date yet.');
        }

        return $calendar->download(collect([$a]), "appointment-{$a->appointment_identifier}.ics");
    }

    public function slots(SlotsRequest $request, string $ref, SlotFinder $slots, QuotePricing $pricing): JsonResponse
    {
        $a = $this->records->appointment($request->customerId(), $ref);
        if (! $a->artist_id) {
            throw CustomerRuleViolation::conflict('This appointment has no artist.');
        }
        $hours = $a->quote?->estimate_time ? $pricing->hours($a->quote->estimate_time) : $this->bookedHours($a);

        return response()->json($slots->day((int) $a->artist_id, $request->day(), $hours, $a));
    }

    public function reschedule(BookSlotRequest $request, string $ref, RescheduleAppointment $action): JsonResponse
    {
        $a = $action->handle($this->records->appointment($request->customerId(), $ref), $request->slot());

        return response()->json([
            'appointment' => (new AppointmentDetailResource($a))->resolve($request),
            'message' => $a->appointment_status === 'BOOKED_DEPOSIT_REQUIRED' ? 'New time saved. Please submit your deposit again to confirm.' : 'Your appointment was rescheduled.',
        ]);
    }

    public function deposit(SubmitDepositRequest $request, string $ref, SubmitDeposit $action): JsonResponse
    {
        $a = $action->handle($this->records->appointment($request->customerId(), $ref), (string) $request->validated('paymentMethod'), $request->validated('transactionId'));

        return response()->json(['appointment' => (new AppointmentDetailResource($a))->resolve($request), 'message' => 'Thanks! The artist will check your payment, usually within a day.']);
    }

    public function receipt(DepositReceiptRequest $request, string $ref, AttachDepositReceipt $action): JsonResponse
    {
        $action->handle($this->records->appointment($request->customerId(), $ref), $request->file('receipt'));

        return response()->json(['ok' => true, 'message' => 'Receipt photo added.']);
    }

    public function showReceipt(CustomerRequest $request, string $ref): Response
    {
        $a = $this->records->appointment($request->customerId(), $ref);
        if (! $a->deposit_receipt || ! Storage::disk('local')->exists($a->deposit_receipt)) {
            throw CustomerRuleViolation::notFound('Receipt');
        }

        return Storage::disk('local')->response($a->deposit_receipt, null, ['Cache-Control' => 'private, max-age=300', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function cancel(CancelAppointmentRequest $request, string $ref, CancelAppointment $action): JsonResponse
    {
        $a = $action->handle($this->records->appointment($request->customerId(), $ref), $request->reason());

        return response()->json(['appointment' => (new AppointmentDetailResource($a))->resolve($request), 'message' => 'Your appointment was cancelled.']);
    }

    public function confirm(CustomerRequest $request, string $ref, ConfirmAppointment $action): JsonResponse
    {
        [$a, $already] = $action->handle($this->records->appointment($request->customerId(), $ref));

        return response()->json([
            'appointment' => (new AppointmentDetailResource($a))->resolve($request),
            'message' => $already ? 'Your appointment is already confirmed.' : 'Thanks! Your appointment is confirmed.',
            'already' => $already,
        ]);
    }

    private function bookedHours(Appointment $a): float
    {
        $s = ShopTime::parse($a->start_datetime);
        $e = ShopTime::parse($a->end_datetime);

        return $s && $e ? min(max(($e->getTimestamp() - $s->getTimestamp()) / 3600, 0.5), 12.0) : 1.0;
    }
}
