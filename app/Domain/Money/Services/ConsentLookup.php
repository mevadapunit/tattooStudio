<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Models\Appointment;
use App\Models\PaymentModel;
use App\Models\Quote;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Medical consent state for the payment screens (Laravel checkConsentFormStatus /
 * checkConsentByPayment). A quote's form is "submitted" when link_send_status is 2 or a
 * tatto_form row exists for it.
 */
final class ConsentLookup
{
    /** @return array{submitted: bool, sent: bool, used: bool, formId: int|null, quoteId: int|null, submittedAt: string|null, isConsentUsed: bool} */
    public function forQuote(?int $quoteId): array
    {
        $quote = $quoteId ? Quote::query()->find($quoteId) : null;
        if (! $quote) {
            return ['submitted' => false, 'sent' => false, 'used' => false, 'formId' => null, 'quoteId' => null, 'submittedAt' => null, 'isConsentUsed' => false];
        }
        $form = DB::table('tatto_form')->where('quote_id', $quote->id)->orderByDesc('id')->first(['id', 'todaysdate']);

        return [
            'submitted' => (string) $quote->link_send_status === '2' || $form !== null,
            'sent' => (string) $quote->link_send_status === '1',
            'used' => false,
            'formId' => $form ? (int) $form->id : null,
            'quoteId' => (int) $quote->id,
            'submittedAt' => $form?->todaysdate ?: null,
            'isConsentUsed' => (int) $quote->is_consent_used === 1,
        ];
    }

    /**
     * Walk-in gate: the customer's latest walk-in quote with this artist. Submitted and unused → OK;
     * already used by a payment → a new form is needed for this tattoo.
     */
    public function walkIn(int $artistId, int $customerId): array
    {
        $latest = Quote::query()->where('artist_id', $artistId)->where('user_id', $customerId)->where('quote_type', 1)->latest('id')->value('id');
        $c = $this->forQuote($latest ? (int) $latest : null);
        if ($c['submitted'] && $c['isConsentUsed']) {
            return ['submitted' => false, 'sent' => false, 'used' => true, 'formId' => null, 'quoteId' => null, 'submittedAt' => null, 'isConsentUsed' => true];
        }

        return $c;
    }

    /** Installment gate + detail page: the appointment's quote, else the payment's own. */
    public function forPayment(PaymentModel $p): array
    {
        $appt = $p->appointment_id ? Appointment::query()->find($p->appointment_id, ['id', 'quote_id']) : null;
        $quoteId = $appt?->quote_id ?: $p->quote_id;
        $c = $this->forQuote($quoteId ? (int) $quoteId : null);
        unset($c['isConsentUsed']);

        return $c + ['required' => (bool) $quoteId, 'appointmentId' => $appt ? (int) $appt->id : null];
    }

    /**
     * Consent per list row: the appointment's quote, else the payment's quote, else the customer's
     * latest quote with that artist.
     *
     * @param  Collection<int, PaymentModel>  $rows
     * @return array<int, array{submitted: bool, formId: int|null, quoteId: int|null}>
     */
    public function forRows(Collection $rows): array
    {
        $apptQuote = Appointment::query()->whereIn('id', $rows->pluck('appointment_id')->filter()->unique())->pluck('quote_id', 'id');
        $quoteOf = [];
        $fallback = [];
        foreach ($rows as $r) {
            $q = ($r->appointment_id ? ($apptQuote[$r->appointment_id] ?? null) : null) ?: $r->quote_id;
            $quoteOf[$r->id] = $q ? (int) $q : null;
            if (! $q && $r->artist_id) {
                $fallback[] = $r;
            }
        }
        if ($fallback !== []) {
            $latest = Quote::query()
                ->where(function ($w) use ($fallback): void {
                    foreach ($fallback as $r) {
                        $w->orWhere(fn ($x) => $x->where('user_id', $r->customer_id)->where('artist_id', $r->artist_id));
                    }
                })
                ->orderByDesc('id')->get(['id', 'user_id', 'artist_id']);
            foreach ($fallback as $r) {
                $hit = $latest->first(fn ($q) => (int) $q->user_id === (int) $r->customer_id && (int) $q->artist_id === (int) $r->artist_id);
                $quoteOf[$r->id] = $hit ? (int) $hit->id : null;
            }
        }
        $quoteIds = array_values(array_unique(array_filter($quoteOf)));
        $forms = $quoteIds === [] ? collect() : DB::table('tatto_form')->whereIn('quote_id', $quoteIds)->orderBy('id')->get(['id', 'quote_id'])->unique('quote_id')->pluck('id', 'quote_id');

        $out = [];
        foreach ($quoteOf as $id => $quoteId) {
            $formId = $quoteId ? ($forms[$quoteId] ?? null) : null;
            $out[$id] = ['submitted' => $formId !== null, 'formId' => $formId ? (int) $formId : null, 'quoteId' => $quoteId];
        }

        return $out;
    }
}
