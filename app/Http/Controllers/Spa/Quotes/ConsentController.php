<?php

namespace App\Http\Controllers\Spa\Quotes;

use App\Helper\UserHelper;
use App\Models\Appointment;
use App\Models\CustomerConversion;
use App\Models\Quote;
use App\Models\Tattoform;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Consent / medical form for staff: send the link, the payment-form gate (status, conversion,
 * convert) and the submitted form itself. Replaces PaymentController sendConsentEmail,
 * checkConsentFormStatus, checkConsentByPayment, checkCustomerConversion, convertToCustomer and
 * DashboardController::getMedicalForm. All ids are checked against the user's artist scope.
 */
class ConsentController extends QuotesBase
{
    /**
     * sendConsentEmail: { quoteId (+ appointmentId = appointment identifier for the subject) }.
     * The customer and artist come from the quote (the Blade endpoint trusted posted ids); the
     * emailed link points at that quote, so it is required (get one from POST /consent/check).
     */
    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'quoteId' => ['required', 'integer'],
            'appointmentId' => ['nullable', 'string', 'max:64'],
        ], ['quoteId.required' => 'There is no quote to send the consent form for.']);

        $quote = Quote::find($data['quoteId']) ?? $this->notFound('This quote');
        $userId = (int) $quote->user_id;
        $artistId = (int) $quote->artist_id;
        $user = User::find($userId);
        $artist = User::find($artistId);
        if (!$user || !$artist || !$this->canSeeArtist($artistId)) {
            $this->fail(404, 'NOT_FOUND', 'User or artist not found');
        }

        $identifier = $data['appointmentId'] ?? null;
        if (!$identifier) {
            $identifier = Appointment::where('quote_id', $quote->id)->value('appointment_identifier');
        }

        if ((string) $quote->link_send_status === '2') {
            $this->fail(409, 'SUBMITTED', 'The consent form for this quote was already submitted.');
        }
        if (!$this->sendConsentMail($user->email, $artist, $user->id, $quote->id, $identifier)) {
            $this->fail(502, 'MAIL_FAILED', 'Failed to send consent email');
        }
        Quote::where('id', $quote->id)->update(['pdf_path' => null, 'link_send_status' => '1']);
        return $this->ok(['message' => 'Consent email sent successfully']);
    }

    /**
     * checkConsentFormStatus. Like the Blade endpoint it may create a new walk-in quote (when the
     * last consent was already used by a payment, or none exists), so it is a POST here.
     */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate([
            'userId' => ['nullable', 'integer'],
            'artistId' => ['nullable', 'integer'],
            'quoteId' => ['nullable', 'integer'],
            'appointmentId' => ['nullable', 'integer'],
        ]);
        $answer = fn (bool $submitted, string $message, ?int $quoteId) => response()->json([
            'isSubmitted' => $submitted, 'showPopup' => !$submitted, 'message' => $message, 'quoteId' => $quoteId,
        ]);

        if (!empty($data['appointmentId'])) {
            $appointment = Appointment::find($data['appointmentId']);
            $quote = $appointment?->quote_id ? Quote::find($appointment->quote_id) : null;
            if ($quote && $this->canSeeArtist((int) $quote->artist_id)) {
                return (string) $quote->link_send_status === '2'
                    ? $answer(true, 'Consent already submitted', $quote->id)
                    : $answer(false, 'Consent form pending', $quote->id);
            }
        }
        if (!empty($data['quoteId'])) {
            $quote = Quote::find($data['quoteId']);
            if ($quote && $this->canSeeArtist((int) $quote->artist_id)) {
                return (string) $quote->link_send_status === '2'
                    ? $answer(true, 'Consent already submitted', $quote->id)
                    : $answer(false, 'Consent form pending', $quote->id);
            }
        }

        $userId = (int) ($data['userId'] ?? 0);
        $artistId = (int) ($data['artistId'] ?? 0);
        if ($userId && $artistId) {
            if (!$this->canSeeArtist($artistId) || !User::whereKey($userId)->exists()) {
                $this->notFound('This customer');
            }
            $latest = Quote::where('user_id', $userId)->where('artist_id', $artistId)->latest('id')->first();
            if ($latest) {
                if ((string) $latest->link_send_status === '2') {
                    if ((int) $latest->is_consent_used === 1) {
                        $new = $this->newWalkInQuote($userId, $artistId);
                        return $answer(false, 'Payment already done - New quote created', $new->id);
                    }
                    return $answer(true, 'Consent already submitted - Payment pending', $latest->id);
                }
                return $answer(false, 'Consent form pending', $latest->id);
            }
            $new = $this->newWalkInQuote($userId, $artistId);
            return $answer(false, 'New quote created - Consent required', $new->id);
        }

        return $answer(false, 'Consent form pending', null);
    }

    /** checkConsentByPayment: is there a submitted form for the appointment / quote / latest quote? */
    public function byPayment(Request $request): JsonResponse
    {
        $quote = null;
        if ($appointmentId = $request->integer('appointmentId')) {
            $appointment = Appointment::find($appointmentId);
            $quote = $appointment?->quote_id ? Quote::find($appointment->quote_id) : null;
        }
        if (!$quote && ($quoteId = $request->integer('quoteId'))) {
            $quote = Quote::find($quoteId);
        }
        if (!$quote && ($userId = $request->integer('userId')) && ($artistId = $request->integer('artistId'))) {
            $quote = Quote::where('user_id', $userId)->where('artist_id', $artistId)->latest('id')->first();
        }
        if ($quote && !$this->canSeeArtist((int) $quote->artist_id)) {
            $quote = null;
        }
        $form = $quote ? DB::table('tatto_form')->where('quote_id', $quote->id)->first(['id']) : null;

        return response()->json([
            'isSubmitted' => (bool) $form,
            'medicalFormId' => $form?->id,
            'quoteId' => $quote?->id,
            'pdfUrl' => $quote && (string) $quote->link_send_status === '2' ? $quote->pdf_path : null,
        ]);
    }

    /** checkCustomerConversion. */
    public function conversion(Request $request): JsonResponse
    {
        $artistId = $request->integer('artistId');
        if (!$this->canSeeArtist($artistId)) {
            return response()->json(['isConverted' => false]);
        }
        return response()->json(['isConverted' => CustomerConversion::where('user_id', $request->integer('userId'))->where('artist_id', $artistId)->exists()]);
    }

    /** PaymentController::convertToCustomer (by appointment, via UserHelper). */
    public function convert(Request $request): JsonResponse
    {
        $request->validate(['appointmentId' => ['required', 'integer']]);
        $appointment = Appointment::find($request->integer('appointmentId'));
        if (!$appointment || !$this->canSeeArtist((int) $appointment->artist_id)) {
            $this->notFound('This appointment');
        }
        try {
            $ok = UserHelper::convertToCustomer($appointment);
        } catch (\Throwable $e) {
            Log::error('Error converting customer: ' . $e->getMessage());
            $this->fail(500, 'CONVERT_FAILED', 'An error occurred while converting the customer');
        }
        return $ok ? $this->ok(['message' => 'Customer converted successfully']) : $this->fail(400, 'CONVERT_FAILED', 'Failed to convert customer');
    }

    /** The submitted medical / consent form (getMedicalForm). */
    public function medicalForm(int $id): JsonResponse
    {
        $f = Tattoform::find($id);
        if (!$f || !$this->canSeeArtist((int) $f->artist_id)) {
            $this->notFound('This medical form');
        }
        $artist = User::find($f->artist_id);
        $customer = User::find($f->user_id);
        $file = fn ($p) => $p ? asset('storage/' . ltrim($p, '/')) : null;
        $pdf = $f->quote_id ? Quote::whereKey($f->quote_id)->value('pdf_path') : null;

        return response()->json(['data' => [
            'id' => $f->id,
            'quoteId' => $f->quote_id,
            'pdfUrl' => $pdf,
            'artist' => ['id' => $artist?->id, 'name' => $artist?->name, 'address' => $this->artistAddress($artist)],
            'customer' => $this->person($customer),
            'answers' => collect(ConsentFormController::QUESTIONS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'value' => (string) $f->{$key} === '1'])->values(),
            'conditions' => collect(ConsentFormController::CONDITIONS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'value' => (string) $f->{$key} === '1'])->values(),
            'note' => $f->note,
            'name' => $f->name,
            'todaysDate' => $this->day($f->todaysdate),
            'birthdate' => $this->day($f->birthdate),
            'phone' => $f->phone,
            'address' => $f->address,
            'address2' => $f->address2,
            'city' => $f->city,
            'state' => $f->state,
            'zipcode' => $f->zipcode,
            'country' => $f->country,
            'signatureUrl' => $file($f->signature),
            'licenceFrontUrl' => $file($f->driving_licence_front),
            'licenceBackUrl' => $file($f->driving_licence_back),
            'legal' => ConsentFormController::legal($artist?->name ?? 'N/A'),
        ]]);
    }

    private function newWalkInQuote(int $userId, int $artistId): Quote
    {
        return Quote::create([
            'booking_identifier' => Str::random(12),
            'artist_id' => $artistId,
            'user_id' => $userId,
            'quote_type' => 1,
            'link_send_status' => '0',
            'is_consent_used' => 0,
            'pdf_path' => null,
        ]);
    }
}
