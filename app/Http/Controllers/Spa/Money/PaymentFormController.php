<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Money;

use App\Domain\Money\Actions\SendWalkInConsent;
use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Services\AppointmentPayments;
use App\Domain\Money\Services\ArtistSettings;
use App\Domain\Money\Services\ConsentLookup;
use App\Domain\Money\Services\CustomerDirectory;
use App\Domain\Money\Support\Mailable;
use App\Domain\Money\Support\Money;
use App\Domain\Money\Support\MoneyContext;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Money\MoneyReadRequest;
use App\Http\Requests\Spa\Money\WalkInConsentRequest;
use App\Http\Requests\Spa\Money\WalkInCustomerRequest;
use App\Models\Appointment;
use App\Models\BodyPlacementMapping;
use App\Models\PaymentModel;
use App\Models\Placement;
use App\Models\Quote;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Http\JsonResponse;

/** Helpers for the payment form: artist / customer pickers, split settings, prefill and the consent gate. */
final class PaymentFormController extends SpaController
{
    public function __construct(
        private readonly MoneyContext $ctx,
        private readonly ConsentLookup $consent,
    ) {}

    /** Searchable artist picker over every in-scope artist. */
    public function artists(MoneyReadRequest $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $rows = $this->ctx->scope(User::query()->where('type', 'artist'), 'id')
            ->when($request->integer('id'), fn ($b, int $id) => $b->whereKey($id))
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('username', 'like', "%{$q}%")))
            ->orderBy('name')->limit(25)->get();

        return response()->json($rows->map(fn (User $u): array => ['id' => (int) $u->id, 'name' => $u->name, 'email' => $u->email, 'avatarUrl' => SpaSession::avatarUrl($u)])->values());
    }

    /** Pay types + split settings + placements for the payment forms. */
    public function options(MoneyReadRequest $request, ArtistSettings $settings): JsonResponse
    {
        $artistId = $this->acting($request);
        $s = $artistId ? $settings->for($artistId) : null;

        return response()->json([
            'artistId' => $artistId,
            'artistName' => $s?->name,
            'paymentMethods' => $s?->paymentMethods ?? ['cash'],
            'shopPercentage' => $s?->fees->shopPercentage ?? 40,
            'ccFees' => $s?->fees->ccFees?->value,
            'ccFeesPercentage' => $s?->fees->ccFeesPercentage ?? 0,
            'methods' => PaymentMethod::options(),
            'placements' => Placement::query()->orderBy('title')->get(['id', 'title'])->map(fn ($p): array => ['value' => (int) $p->id, 'label' => $p->title])->values(),
        ]);
    }

    public function artistCustomers(MoneyReadRequest $request, CustomerDirectory $customers): JsonResponse
    {
        $artistId = $this->acting($request) ?? throw MoneyFailure::notFound('Artist');

        return response()->json($customers->search($artistId, trim((string) $request->query('q', '')) ?: null, $request->integer('id') ?: null));
    }

    /** Pre-flight for the walk-in form: is a consent form on file for this customer? */
    public function customerCheck(MoneyReadRequest $request, CustomerDirectory $customers): JsonResponse
    {
        $artistId = $this->acting($request) ?? throw MoneyFailure::notFound('Artist');
        $customerId = $request->integer('customerId');
        $c = $this->consent->walkIn($artistId, $customerId);
        unset($c['isConsentUsed']);

        return response()->json([
            'converted' => $customers->isConverted($artistId, $customerId),
            'canSend' => Mailable::ok(User::query()->whereKey($customerId)->value('email')),
            'consent' => $c,
        ]);
    }

    public function walkInConsent(WalkInConsentRequest $request, SendWalkInConsent $action): JsonResponse
    {
        $artistId = $this->ctx->actingArtistId($request->validated('artistId')) ?? throw MoneyFailure::notFound('Artist');

        return $this->ok($action->handle($artistId, (int) $request->validated('customerId'), $request->validated()));
    }

    public function walkInCustomer(WalkInCustomerRequest $request, CustomerDirectory $customers): JsonResponse
    {
        $artistId = $this->ctx->actingArtistId($request->validated('artistId')) ?? throw MoneyFailure::invalid('Choose an artist.', ['artistId' => 'Choose an artist']);

        return response()->json($customers->createWalkIn($artistId, (string) $request->validated('name'), $request->validated('email') ?: null, $request->validated('phone') ?: null));
    }

    /** "Make payment" prefill from an appointment (id or identifier). */
    public function prefill(MoneyReadRequest $request, AppointmentPayments $appointments): JsonResponse
    {
        $ref = trim((string) $request->query('appointmentId', ''));
        if ($ref === '') {
            throw MoneyFailure::notFound('Appointment');
        }
        $x = $appointments->load($ref);
        $a = $x->appointment;
        $existing = PaymentModel::query()->where('appointment_id', $a->id)->first(['id', 'total_due']);
        $c = $this->consent->forQuote($a->quote_id ? (int) $a->quote_id : null);
        unset($c['isConsentUsed']);
        $artist = $a->artist_id ? User::query()->find($a->artist_id, ['id', 'name']) : null;

        return response()->json([
            'appointment' => ['id' => (int) $a->id, 'identifier' => $a->appointment_identifier, 'status' => $a->appointment_status, 'startAt' => $this->stamp($a->start_datetime)],
            'artist' => $artist ? ['id' => (int) $artist->id, 'name' => $artist->name] : null,
            'customer' => $a->user ? ['id' => (int) $a->user->id, 'name' => $a->user->name, 'email' => Mailable::display($a->user->email)] : null,
            'design' => $x->design,
            'price' => $x->price,
            'placementId' => $x->placementId,
            'depositPaid' => $x->depositPaid,
            'depositMethod' => $a->payment_method ? PaymentMethod::key((string) $a->payment_method) : null,
            'payable' => Money::round(max($x->price - $x->depositPaid, 0)),
            'existingPayment' => $existing ? ['id' => (int) $existing->id, 'due' => Money::num($existing->total_due)] : null,
            'consent' => $c,
            'blocked' => $appointments->isClosed($a) ? 'This appointment is '.strtolower(str_replace('_', ' ', (string) $a->appointment_status))." and can't take a payment." : null,
        ]);
    }

    /** Walk-in → payment: everything the walk-in already told us, so the form opens filled in. */
    public function walkInPrefill(MoneyReadRequest $request): JsonResponse
    {
        $q = Quote::query()->where('quote_type', 1)->find($request->integer('walkInId'));
        if (! $q || ! $this->ctx->allows($q->artist_id ? (int) $q->artist_id : null)) {
            throw MoneyFailure::notFound('Walk-in');
        }
        $placementId = $q->placement && ctype_digit((string) $q->placement) ? (int) $q->placement : null;
        $views = array_values(array_filter(array_map('trim', explode(',', (string) $q->front_back_view))));
        if (! $placementId && $views !== []) {
            $placementId = BodyPlacementMapping::query()->whereIn('body_placement_value', $views)->whereNotNull('placement_id')->value('placement_id');
        }
        $c = $this->consent->forQuote((int) $q->id);
        unset($c['isConsentUsed']);
        $customer = User::query()->find($q->user_id, ['id', 'name', 'email', 'phone', 'walkin']);
        $artist = User::query()->find($q->artist_id, ['id', 'name']);
        $appt = Appointment::query()->where('quote_id', $q->id)->latest('id')->first(['id', 'appointment_identifier']);

        return response()->json([
            'walkIn' => ['id' => (int) $q->id],
            'appointment' => $appt ? ['id' => (int) $appt->id, 'identifier' => $appt->appointment_identifier] : null,
            'artist' => $artist ? ['id' => (int) $artist->id, 'name' => $artist->name] : null,
            'customer' => $customer ? ['id' => (int) $customer->id, 'name' => $customer->name, 'email' => Mailable::display($customer->email), 'phone' => $customer->phone, 'walkIn' => (int) $customer->walkin === 1] : null,
            'design' => (string) ($q->design_name ?? ''),
            'price' => Money::num($q->discounted_price) ?: (Money::num($q->provide_price) ?: null),
            'placementId' => $placementId ? (int) $placementId : null,
            'consent' => $c,
        ]);
    }

    private function acting(MoneyReadRequest $request): ?int
    {
        return $this->ctx->actingArtistId($request->integer('artistId') ?: null);
    }
}
