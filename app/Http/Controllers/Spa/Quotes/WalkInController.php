<?php

namespace App\Http\Controllers\Spa\Quotes;

use App\Domain\Bookings\DTOs\FunnelFacts;
use App\Domain\Bookings\Services\WalkInFunnel;
use App\Domain\Bookings\Support\Mailbox;
use App\Models\PaymentModel;
use App\Models\Spa\Reviews\CustomerReview;

use App\Models\Appointment;
use App\Models\BodyPlacementMapping;
use App\Models\Customers;
use App\Models\CustomerConversion;
use App\Models\Placement;
use App\Models\Quote;
use App\Models\Sales;
use App\Models\Tattoform;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Walk-ins (quote_type 1): list + archive, new walk-in (consent link by email), resend, convert to
 * customer, archive, delete; plus the walk-in quote the payment form creates.
 * Replaces DashboardController getWalkIn, getWalkinArchives, SendLink, convertToCustomer,
 * getAppointmentsByEmail, permanentDelete, deleteQuote, qouteArchiveMove and
 * PaymentController::createWalkInQuote. Front desk (Studio Admin) may use everything here
 * except createQuote.
 */
class WalkInController extends QuotesBase
{
    public function index(Request $request): JsonResponse
    {
        $base = $this->baseQuery($request);
        $counts = ['all' => (clone $base)->count()];
        foreach (['not_sent' => ['0', ''], 'sent' => ['1'], 'submitted' => ['2']] as $k => $vals) {
            $counts[$k] = $this->whereConsent(clone $base, $k)->count();
        }
        $status = $request->query('status');
        if (isset($counts[$status]) && $status !== 'all') {
            $this->whereConsent($base, $status);
        }

        $page = $this->paginate($base->with('user', 'artist', 'appointment'), $request, ['createdAt' => 'created_at', 'updatedAt' => 'updated_at'], null, '-updatedAt');
        $rows = collect($page['data']);

        // Converted = a customer with this email was converted by the walk-in's artist (Blade flag).
        $emails = $rows->pluck('user.email')->filter()->unique()->values();
        $converted = $emails->isEmpty() ? collect() : CustomerConversion::join('users', 'users.id', '=', 'customer_conversions.user_id')
            ->whereIn('users.email', $emails)
            ->get(['customer_conversions.artist_id', 'users.email'])
            ->map(fn ($r) => $r->artist_id . '|' . strtolower($r->email))->flip();
        $userIds = $rows->pluck('user_id')->filter()->unique()->values();
        $forms = $userIds->isEmpty() ? collect() : Tattoform::whereIn('user_id', $userIds)->get(['id', 'user_id', 'artist_id', 'quote_id']);

        // Payments taken for the walk-in (on its quote, or on the appointment it was booked as) and review requests.
        $apptIds = $rows->pluck('appointment.id')->filter()->values();
        $pays = PaymentModel::where(fn ($w) => $w->whereIn('quote_id', $rows->pluck('id'))->orWhereIn('appointment_id', $apptIds))->get(['id', 'quote_id', 'appointment_id', 'total_due']);
        $reviews = CustomerReview::where(fn ($w) => $w->whereIn('appointment_id', $apptIds)->orWhereIn('payment_id', $pays->pluck('id')))->get();
        $funnel = app(WalkInFunnel::class);

        $page['data'] = $rows->map(function (Quote $q) use ($converted, $forms, $pays, $reviews, $funnel) {
            $row = $this->row($q, $converted, $forms);
            $a = $q->appointment;
            $p = $pays->filter(fn ($x) => (int) $x->quote_id === (int) $q->id || ($a && (int) $x->appointment_id === (int) $a->id));
            $sameDay = ! $a && $p->isNotEmpty();
            $paidFull = $p->isNotEmpty() && $p->every(fn ($x) => (float) $x->total_due <= 0);
            $review = ($a ? $reviews->firstWhere('appointment_id', $a->id) : null) ?? $reviews->first(fn ($r) => $p->pluck('id')->contains($r->payment_id));
            $row['stage'] = $funnel->for(new FunnelFacts(
                formSigned: $row['consentState'] === 'submitted' || $row['medicalFormId'] !== null,
                hasTattoo: (bool) $a || $p->isNotEmpty() || ($q->design_name && (float) ($q->discounted_price ?: $q->provide_price) > 0),
                booked: (bool) $a,
                sameDay: $sameDay,
                paidFull: $paidFull,
                done: ($a && $a->getAttribute('completed_at')) || ($sameDay && $paidFull),
                aftercare: false,
                canEmail: Mailbox::deliverable($q->user?->email),
                review: $review?->status()->value,
                converted: $row['converted'],
            ));

            return $row;
        })->values();

        return response()->json($page + ['counts' => $counts, 'artists' => $this->artistOptions()]);
    }

    /** Artists the user may start a walk-in for (ARTIST: just themselves). */
    public function options(): JsonResponse
    {
        $me = $this->user();
        return response()->json([
            'artists' => $this->role() === 'ARTIST' ? [['id' => $me->id, 'name' => $me->name]] : $this->artistOptions(),
            'placements' => Placement::orderBy('title')->get(['id', 'title'])->map(fn ($p) => ['id' => $p->id, 'title' => $p->title])->values(),
        ]);
    }

    /**
     * Upcoming appointments of this email whose consent form is still pending
     * (getAppointmentsByEmail): the walk-in screen offers to send the form for one of them instead.
     */
    public function appointments(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:191']]);
        $user = User::where('email', strtolower(trim($request->input('email'))))->first();
        if (!$user) {
            return response()->json(['data' => []]);
        }
        $rows = $this->artistScope(Appointment::with('quote', 'artist:id,name')->where('user_id', $user->id), 'artist_id', $request)
            ->whereHas('quote', fn ($q) => $q->whereIn('link_send_status', [0, 1])->whereNull('pdf_path'))
            ->where('start_datetime', '>=', now(self::TZ))
            ->orderBy('start_datetime')
            ->limit(50)
            ->get(['id', 'quote_id', 'appointment_identifier', 'design_name', 'start_datetime', 'user_id', 'artist_id']);

        return response()->json(['data' => $rows->map(fn ($a) => [
            'id' => $a->id,
            'identifier' => $a->appointment_identifier,
            'designName' => $a->design_name,
            'startAt' => $this->stamp($a->start_datetime),
            'quoteId' => $a->quote_id,
            'userId' => $a->user_id,
            'artist' => $a->artist ? ['id' => $a->artist->id, 'name' => $a->artist->name] : null,
            'consentState' => $this->consentState($a->quote?->link_send_status),
        ])->values()]);
    }

    /** New walk-in: SendLink with type=walkin (customer by email, walk-in quote, consent email). */
    public function store(Request $request): JsonResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'name' => ['nullable', 'string', 'max:191'],
            'artistId' => ['nullable', 'integer'],
        ], ['email.required' => 'Please enter an email address.', 'email.email' => 'Please enter a valid email address.']);

        $artistId = $this->role() === 'ARTIST' ? $this->user()->id : (int) ($data['artistId'] ?? 0);
        if (!$artistId && $this->role() !== 'ARTIST') {
            throw \Illuminate\Validation\ValidationException::withMessages(['artistId' => ['Choose the artist.']]);
        }
        $artist = User::where('type', 'artist')->find($artistId);
        if (!$artist || !$this->canSeeArtist($artist->id)) {
            $this->notFound('This artist');
        }

        $email = $data['email'];
        $me = $this->user();
        if ($me && strtolower((string) $me->email) === $email) {
            $this->fieldError('You cannot send a walk-in to your own email address.');
        }
        $blocked = User::where('email', $email)->whereIn('type', ['admin', 'sales'])->first();
        if ($blocked) {
            $this->fieldError('This email is registered as a ' . ucfirst($blocked->type) . ' account. Cannot create walk-in.');
        }
        if (Sales::where('email', $email)->exists()) {
            $this->fieldError('This email is registered in Sales. Cannot create walk-in.');
        }

        $customer = User::where('email', $email)->where('type', 'customer')->first();
        if (!$customer) {
            $customer = User::create([
                'name' => $data['name'] ?? $email,
                'email' => $email,
                'password' => bcrypt($email),
                'username' => $email,
                'type' => 'customer',
                'from_type' => 'walkin-customer',
                'original_email' => $email,
            ]);
        }

        $quote = Quote::create([
            'booking_identifier' => Str::random(12),
            'artist_id' => $artist->id,
            'user_id' => $customer->id,
            'quote_type' => 1,
        ]);

        $sent = $this->sendConsentMail($email, $artist, $customer->id, $quote->id);
        $quote->update(['pdf_path' => null, 'link_send_status' => '1']);

        return $this->ok([
            'message' => $sent ? 'Email sent successfully.' : 'Walk-in saved, but the email could not be sent.',
            'id' => $quote->id,
            'customer' => $this->person($customer),
        ]);
    }

    /** Send / resend the consent link for an existing walk-in (SendLink without type). */
    public function send(int $id): JsonResponse
    {
        $quote = $this->ownQuote($id, 1);
        if ((string) $quote->link_send_status === '2') {
            $this->fail(409, 'SUBMITTED', 'The consent form for this walk-in was already submitted.');
        }
        if (!$quote->user || !$quote->artist) {
            $this->fail(409, 'NO_CUSTOMER', 'This walk-in has no customer to send the form to.');
        }
        $identifier = $quote->appointment?->appointment_identifier ?: null;
        $sent = $this->sendConsentMail($quote->user->email, $quote->artist, $quote->user->id, $quote->id, $identifier);
        Quote::where('id', $quote->id)->update(['pdf_path' => null, 'link_send_status' => '1']);

        return $sent ? $this->ok(['message' => 'Email sent successfully.']) : $this->fail(502, 'MAIL_FAILED', 'The email could not be sent. Please try again.');
    }

    /** Convert the walk-in's person to a customer of the artist (DashboardController::convertToCustomer). */
    public function convert(int $id): JsonResponse
    {
        $quote = $this->ownQuote($id, 1);
        $artistUser = $quote->user ? User::with('leadSource')->find($quote->user->id) : null;
        if (!$artistUser) {
            $this->fail(409, 'NO_CUSTOMER', 'This walk-in has no customer.');
        }
        $artistId = (int) $quote->artist_id;

        $latestForm = Tattoform::where('user_id', $artistUser->id)->where('artist_id', $artistId)->orderBy('id', 'desc')->first();
        if (!$latestForm) {
            $this->fail(409, 'NO_FORM', 'This customer has not filled the medical form yet. Converting without form data may leave the profile incomplete.');
        }

        $originalEmail = $artistUser->original_email ?? $artistUser->email;
        $existingCustomer = User::where('email', $originalEmail)->where('type', 'customer')->first();
        $existingArtist = User::where('email', $originalEmail)->where('type', 'artist')->first();
        $customerPassword = $existingArtist ? $existingArtist->password : $artistUser->password;
        $now = now(self::TZ);

        if ($existingCustomer) {
            $customerUser = $existingCustomer;
            $customerUser->update([
                'name' => $latestForm->name ?: $customerUser->name,
                'phone' => $latestForm->phone ?: $customerUser->phone,
                'dob' => $latestForm->birthdate ?: $customerUser->dob,
                'address' => $latestForm->address ?: $customerUser->address,
                'address2' => $latestForm->address2 ?: $customerUser->address2,
                'country' => $latestForm->country ?: $customerUser->country,
                'city' => $latestForm->city ?: $customerUser->city,
                'zipcode' => $latestForm->zipcode ?: $customerUser->zipcode,
                'state' => $latestForm->stateid ?: $latestForm->state ?: $customerUser->state,
                'password' => $customerPassword,
                'created_by' => $artistId,
                'coverted_date' => $now,
                'from_type' => 'walkin-customer',
                'original_email' => $originalEmail,
            ]);
        } else {
            $customerUser = User::create([
                'name' => $latestForm->name ?: $artistUser->name,
                'email' => $originalEmail,
                'phone' => $latestForm->phone ?: $artistUser->phone,
                'dob' => $latestForm->birthdate ?: $artistUser->dob,
                'address' => $latestForm->address ?: $artistUser->address,
                'address2' => $latestForm->address2 ?: $artistUser->address2,
                'country' => $latestForm->country ?: $artistUser->country,
                'city' => $latestForm->city ?: $artistUser->city,
                'zipcode' => $latestForm->zipcode ?: $artistUser->zipcode,
                'state' => $latestForm->stateid ?: $latestForm->state ?: $artistUser->state,
                'username' => $artistUser->username . '_customer_' . time(),
                'password' => $customerPassword,
                'type' => 'customer',
                'created_by' => $artistId,
                'coverted_date' => $now,
                'from_type' => 'walkin-customer',
                'original_email' => $originalEmail,
            ]);
        }

        Customers::firstOrCreate(['user_id' => $customerUser->id], ['email' => $originalEmail, 'status' => 1]);

        if (!CustomerConversion::where('user_id', $customerUser->id)->where('artist_id', $artistId)->exists()) {
            CustomerConversion::create(['user_id' => $customerUser->id, 'artist_id' => $artistId, 'converted_at' => $now]);
        }

        return $this->ok(['message' => 'Customer Converted Successfully.', 'customerId' => $customerUser->id]);
    }

    public function archive(Request $request): JsonResponse
    {
        $request->validate(['ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['integer'], 'archived' => ['sometimes', 'boolean']], ['ids.required' => 'Select at least one row']);
        $archived = $request->boolean('archived', true);
        $n = $this->artistScope(Quote::whereIn('id', $request->input('ids'))->where('quote_type', 1), 'artist_id')->update(['isarchive' => $archived ? 1 : 0]);
        return $this->ok(['message' => "{$n} walk-in" . ($n === 1 ? '' : 's') . ($archived ? ' moved to the archive.' : ' restored.'), 'count' => $n]);
    }

    /** deleteQuote (active) / permanentDelete (archived): both remove the row. */
    public function destroy(int $id): JsonResponse
    {
        $this->ownQuote($id, 1)->delete();
        return $this->ok(['message' => 'Walk-in deleted successfully!']);
    }

    /**
     * Walk-in quote for a payment (PaymentController::createWalkInQuote): reuses an identical one.
     * For the payments module's "record a walk-in payment" flow.
     */
    public function createQuote(Request $request): JsonResponse
    {
        $data = $request->validate([
            'userId' => ['required', 'integer', 'exists:users,id'],
            'artistId' => ['required', 'integer'],
            'designName' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'placement' => ['nullable', 'integer'],
        ]);
        if (!$this->canSeeArtist((int) $data['artistId']) || !User::where('type', 'artist')->whereKey($data['artistId'])->exists()) {
            $this->notFound('This artist');
        }

        $existing = Quote::where('user_id', $data['userId'])
            ->where('artist_id', $data['artistId'])
            ->where('design_name', $data['designName'])
            ->where('provide_price', $data['price'])
            ->where('quote_type', 1)
            ->first();
        if ($existing) {
            return $this->ok(['quoteId' => $existing->id, 'message' => 'Existing quote retrieved successfully']);
        }

        $bodyPlacementValue = null;
        if (!empty($data['placement'])) {
            $bodyPlacementValue = BodyPlacementMapping::where('placement_id', $data['placement'])->value('body_placement_value');
        }
        $quote = Quote::create([
            'booking_identifier' => Str::random(12),
            'artist_id' => $data['artistId'],
            'user_id' => $data['userId'],
            'quote_type' => 1,
            'design_name' => $data['designName'],
            'provide_price' => $data['price'],
            'discounted_price' => $data['price'],
            'front_back_view' => $bodyPlacementValue,
            'link_send_status' => '0',
        ]);

        return $this->ok(['quoteId' => $quote->id, 'message' => 'Quote created successfully']);
    }

    private function baseQuery(Request $request): Builder
    {
        $query = $this->artistScope(Quote::query(), 'artist_id', $request)
            ->where('quote_type', 1)
            ->where('isarchive', $request->query('archived') === '1' ? 1 : 0);
        $this->dateRange($query, $request);
        if ($s = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('design_name', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")));
        }
        return $query;
    }

    private function whereConsent(Builder $query, string $state): Builder
    {
        return match ($state) {
            'submitted' => $query->where('link_send_status', '2'),
            'sent' => $query->where('link_send_status', '1'),
            default => $query->where(fn ($w) => $w->whereNull('link_send_status')->orWhereIn('link_send_status', ['0', ''])),
        };
    }

    private function row(Quote $q, $converted, $forms): array
    {
        $email = strtolower((string) $q->user?->email);
        $userForms = $forms->where('user_id', $q->user_id)->where('artist_id', $q->artist_id);
        $form = $userForms->firstWhere('quote_id', $q->id);
        return [
            'id' => $q->id,
            'designName' => $q->design_name,
            'price' => $this->money($q->provide_price),
            'isArchived' => (int) $q->isarchive === 1,
            'consentState' => $this->consentState($q->link_send_status),
            'pdfUrl' => (string) $q->link_send_status === '2' ? $q->pdf_path : null,
            'medicalFormId' => $form?->id,
            'hasForm' => $userForms->isNotEmpty(),
            'converted' => $email !== '' && isset($converted[$q->artist_id . '|' . $email]),
            'customer' => $this->person($q->user),
            'artist' => $q->artist ? ['id' => $q->artist->id, 'name' => $q->artist->name] : null,
            'appointment' => $q->appointment ? [
                'id' => $q->appointment->id,
                'identifier' => $q->appointment->appointment_identifier,
                'status' => $q->appointment->appointment_status,
                'startAt' => $this->stamp($q->appointment->start_datetime),
            ] : null,
            'createdAt' => $this->stamp($q->created_at),
            'updatedAt' => $this->stamp($q->updated_at),
        ];
    }

    private function fieldError(string $message): never
    {
        throw \Illuminate\Validation\ValidationException::withMessages(['email' => [$message]]);
    }
}
