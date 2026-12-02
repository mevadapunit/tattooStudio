<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Money;

use App\Domain\Money\Services\CardPayments;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Money\CardPaymentsRequest;
use Illuminate\Http\JsonResponse;

/** Settings › Card payments: the artist's own Stripe (Connect Express) account. */
final class CardPaymentsController extends SpaController
{
    public function __construct(private readonly CardPayments $cards) {}

    public function status(CardPaymentsRequest $request): JsonResponse
    {
        return response()->json($this->cards->status((int) $this->user()?->id));
    }

    public function connect(CardPaymentsRequest $request): JsonResponse
    {
        return response()->json(['url' => $this->cards->onboardingUrl((int) $this->user()?->id, (string) ($request->validated('returnPath') ?? '/studio/settings'))]);
    }

    public function dashboard(CardPaymentsRequest $request): JsonResponse
    {
        return response()->json(['url' => $this->cards->dashboardUrl((int) $this->user()?->id)]);
    }
}
