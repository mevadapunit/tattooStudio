<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Customer;

use App\Domain\Customer\Actions\BookQuote;
use App\Domain\Customer\Actions\RequestQuote;
use App\Domain\Customer\Queries\CustomerRecords;
use App\Domain\Customer\Queries\QuoteListQuery;
use App\Domain\Customer\Services\QuotePricing;
use App\Domain\Customer\Services\SlotFinder;
use App\Domain\Customer\Support\QuoteOptions;
use App\Domain\Customer\Support\ShopTime;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Customer\BookSlotRequest;
use App\Http\Requests\Spa\Customer\CustomerRequest;
use App\Http\Requests\Spa\Customer\ListQuotesRequest;
use App\Http\Requests\Spa\Customer\SlotsRequest;
use App\Http\Requests\Spa\Customer\StoreQuoteRequest;
use App\Http\Resources\Spa\Customer\AppointmentDetailResource;
use App\Http\Resources\Spa\Customer\QuoteResource;
use App\Models\Quote;
use Illuminate\Http\JsonResponse;

/** My quotes, Quote Now, and booking a priced quote (reference `customer/quotes`). */
final class QuoteController extends SpaController
{
    public function __construct(
        private readonly QuoteListQuery $list,
        private readonly CustomerRecords $records,
    ) {}

    public function index(ListQuotesRequest $request): JsonResponse
    {
        return response()->json($this->paginate(
            $this->list->build($request->customerId(), $request->filters()),
            $request,
            ['createdAt' => 'created_at', 'designName' => 'design_name'],
            fn (Quote $q): array => (new QuoteResource($q))->resolve($request),
            '-createdAt',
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

    public function options(CustomerRequest $request): JsonResponse
    {
        return response()->json(QuoteOptions::all());
    }

    public function show(CustomerRequest $request, string $ref): JsonResponse
    {
        return response()->json((new QuoteResource($this->records->quote($request->customerId(), $ref)))->resolve($request));
    }

    public function store(StoreQuoteRequest $request, RequestQuote $action): JsonResponse
    {
        $quote = $action->handle($request->customer(), $request->data());

        return response()->json(['id' => $quote->id, 'message' => 'Your quote request was sent. The artist will reply with a price soon.'], 201);
    }

    /** Book page data: quote, whether it can still be booked, today in shop time. */
    public function booking(CustomerRequest $request, string $ref): JsonResponse
    {
        $resource = (new QuoteResource($this->records->quote($request->customerId(), $ref)))->resolve($request);

        return response()->json(['quote' => $resource, 'canBook' => $resource['action'] === 'book', 'today' => ShopTime::today(), 'timezone' => ShopTime::TZ]);
    }

    public function slots(SlotsRequest $request, string $ref, SlotFinder $slots, QuotePricing $pricing): JsonResponse
    {
        $quote = $this->records->quote($request->customerId(), $ref);

        return response()->json($slots->day((int) $quote->artist_id, $request->day(), $pricing->hours($quote->estimate_time)));
    }

    public function book(BookSlotRequest $request, string $ref, BookQuote $action): JsonResponse
    {
        $appointment = $action->handle($this->records->quote($request->customerId(), $ref), $request->slot());
        $held = $appointment->appointment_status === 'BOOKED_DEPOSIT_REQUIRED';

        return response()->json([
            'id' => $appointment->id,
            'identifier' => $appointment->appointment_identifier,
            'status' => $appointment->appointment_status,
            'depositRequired' => $held,
            'message' => $held ? 'Time held! Pay your deposit to book it.' : "You're booked! Your appointment is confirmed.",
            'appointment' => (new AppointmentDetailResource($appointment))->resolve($request),
        ], 201);
    }
}
