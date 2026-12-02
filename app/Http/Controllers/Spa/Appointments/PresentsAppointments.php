<?php

namespace App\Http\Controllers\Spa\Appointments;

use App\Models\Appointment;
use App\Models\BodyPlacementMapping;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * JSON shapes for appointments, shared by the list, detail, calendar and booking endpoints.
 * Needs SpaController (stamp/day/user/isStudioAdmin).
 */
trait PresentsAppointments
{
    /** Statuses that are over (no reschedule / cancel), as on the Blade dashboard modal. */
    protected const CLOSED = ['CANCELLED', 'CANCELLATION_REQUESTED', 'REFUND_INITIATED', 'REFUND_COMPLETED'];

    /** Status tabs. */
    protected const GROUPS = [
        'deposit' => ['BOOKED_DEPOSIT_REQUIRED', 'DEPOSIT_SUBMITTED', 'DEPOSIT_VERIFICATION_FAILED'],
        'confirmed' => ['CONFIRMED', 'DEPOSIT_VERIFIED', 'RESCHEDULED', 'BOOKED_NO_DEPOSIT', 'RESCHEDULE_REQUESTED'],
        'cancelled' => ['CANCELLED', 'CANCELLATION_REQUESTED', 'REFUND_INITIATED', 'REFUND_COMPLETED'],
    ];

    /** Blade Manage modal: the deposit radio buttons show for these statuses only. */
    protected const DECIDABLE = ['DEPOSIT_SUBMITTED', 'DEPOSIT_VERIFICATION_FAILED', 'BOOKED_NO_DEPOSIT', 'RESCHEDULE_REQUESTED'];

    /** quote_id => tatto_form.id for the given appointments (medical / consent form submitted). */
    protected function consentForms(Collection $appointments): Collection
    {
        $ids = $appointments->pluck('quote_id')->filter()->unique()->values();
        return $ids->isEmpty() ? collect() : DB::table('tatto_form')->whereIn('quote_id', $ids)->pluck('id', 'quote_id');
    }

    protected function person($u, bool $phone = true): ?array
    {
        if (!$u) {
            return null;
        }
        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $phone ? ($u->phone ?: null) : null];
    }

    protected function appointmentRow(Appointment $a, Collection $forms): array
    {
        $formId = $a->quote_id ? ($forms[$a->quote_id] ?? null) : null;
        return [
            'id' => $a->id,
            'identifier' => $a->appointment_identifier,
            'status' => $a->appointment_status,
            'designName' => $a->design_name,
            'startAt' => $this->stamp($a->start_datetime),
            'endAt' => $this->stamp($a->end_datetime),
            'day' => $this->day($a->start_datetime),
            'totalQuote' => $a->total_quote !== null ? (float) $a->total_quote : null,
            'depositRequired' => $a->deposit_required === 'Yes',
            'depositAmount' => $a->deposit_amount !== null ? (float) $a->deposit_amount : null,
            'isArchived' => (int) $a->isarchive === 1,
            'completedAt' => $this->stamp($a->getAttribute('completed_at')),
            'customer' => $this->person($a->user),
            'artist' => $a->artist ? ['id' => $a->artist->id, 'name' => $a->artist->name] : null,
            'consent' => ['submitted' => (bool) $formId, 'formId' => $formId, 'state' => $formId ? 'submitted' : ($a->quote_id && $a->relationLoaded('quote') && $a->quote ? ((string) $a->quote->link_send_status === '1' ? 'sent' : ((string) $a->quote->link_send_status === '2' ? 'submitted' : 'not_sent')) : ($a->quote_id ? 'not_sent' : 'none'))],
            'isWalkIn' => $a->relationLoaded('quote') && $a->quote && (string) $a->quote->quote_type === '1',
            'payment' => $a->payment ? ['id' => $a->payment->id, 'totalDue' => (float) $a->payment->total_due] : null,
        ];
    }

    /** "front-forearm-right,back-neck" → "Front Forearm (Right), Back Neck"; free text is kept. */
    protected function placementLabel(?string $value): ?string
    {
        if (!$value || !trim($value)) {
            return null;
        }
        static $names = null;
        $names ??= BodyPlacementMapping::pluck('body_placement_name', 'body_placement_value');
        return collect(explode(',', $value))->map(fn ($k) => trim($k))->filter()
            ->map(fn ($k) => $names[$k] ?? $k)->implode(', ');
    }

    protected function appointmentDetail(Appointment $a): array
    {
        $forms = $this->consentForms(collect([$a]));
        $row = $this->appointmentRow($a, $forms);
        $q = $a->quote;
        $status = $a->appointment_status;
        $closed = in_array($status, self::CLOSED, true);
        $future = $a->start_datetime && $a->start_datetime->format('Y-m-d H:i:s') > now(self::TZ)->format('Y-m-d H:i:s');
        $desk = $this->isStudioAdmin();
        $hasDeposit = $a->deposit_required === 'Yes';
        $hours = $a->start_datetime && $a->end_datetime ? round($a->start_datetime->diffInMinutes($a->end_datetime) / 60, 2) : null;

        return $row + [
            'paymentMethod' => $a->payment_method,
            'transactionId' => $a->transaction_id,
            'refundedTransactionId' => $a->refunded_transaction_id,
            'reason' => $a->reason,
            'message' => $a->message,
            'oldStartAt' => $this->stamp($a->old_start_datetime),
            'oldEndAt' => $this->stamp($a->old_end_datetime),
            'createdAt' => $this->stamp($a->created_at),
            'rescheduleCount' => (int) ($a->reschedule_count ?? 0),
            'durationHours' => $hours,
            'quote' => $q ? [
                'id' => $q->id,
                'size' => $q->size,
                'color' => $q->color,
                'whenGetTattooed' => $q->when_get_tattooed,
                'budget' => $q->budget,
                'ageGroup' => $q->age_group,
                'placement' => $q->front_back_view,
                'placementLabel' => $this->placementLabel($q->front_back_view),
                'description' => $q->description,
                'estimateTime' => $q->estimate_time !== null ? (float) $q->estimate_time : null,
                'createdAt' => $this->stamp($q->created_at),
                'isWalkIn' => (string) $q->quote_type === '1',
            ] : null,
            'quoteDeleted' => !empty($a->quote_id) && !$q,
            'consentPdfUrl' => $row['consent']['formId'] && !$desk ? route('artists.view-user-medical-details', $row['consent']['formId']) : null,
            'can' => [
                'verifyDeposit' => in_array($status, self::DECIDABLE, true),
                'rejectDeposit' => $hasDeposit && in_array($status, self::DECIDABLE, true),
                'reschedule' => !$closed && $future,
                'edit' => !$closed && $future,
                'cancel' => !$closed && $future,
                'refund' => in_array($status, ['CANCELLED', 'CANCELLATION_REQUESTED'], true) && (float) $a->deposit_amount > 0 && !$a->refunded_transaction_id,
                'makePayment' => !$desk && in_array($status, ['CONFIRMED', 'RESCHEDULED'], true) && !$a->payment,
                'addInstallment' => !$desk && in_array($status, ['CONFIRMED', 'RESCHEDULED'], true) && $a->payment && $a->payment->total_due > 0,
                'sendConsent' => !$row['consent']['submitted'],
                'viewConsent' => (bool) $row['consent']['formId'] && !$desk,
                'viewCustomer' => !$desk,
                // "Tattoo done": once the session has started and no deposit is outstanding.
                'done' => !$a->getAttribute('completed_at') && !$closed && !$future && $a->start_datetime
                    && !in_array($status, ['BOOKED_DEPOSIT_REQUIRED', 'DEPOSIT_SUBMITTED', 'DEPOSIT_VERIFICATION_FAILED'], true),
            ],
        ];
    }
}
