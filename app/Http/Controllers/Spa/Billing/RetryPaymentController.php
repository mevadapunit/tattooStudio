<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Billing;

use App\Domain\Billing\Actions\RetryFailedPayment;
use App\Domain\Billing\DTOs\RetryOutcome;
use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Http\Controllers\Spa\SpaController;
use App\Models\SubscriptionFailureLog;
use Illuminate\Http\JsonResponse;

/**
 * Public /subscription/retry-payment/{token}: the link from the failed-payment email. The token
 * is checked first; retrying needs the owning artist signed in.
 */
final class RetryPaymentController extends SpaController
{
    public function __construct(private readonly RetryFailedPayment $retry) {}

    /** GET /billing/retry/{token} */
    public function show(string $token, SubscriptionPresenter $present): JsonResponse
    {
        $log = $this->log($token);
        if (! $log) {
            return response()->json((new RetryOutcome('invalid', 'This link is invalid or has expired.'))->toArray());
        }
        if ($refused = $this->retry->refusal($log, $this->artistId())) {
            return response()->json($refused->toArray() + ['planName' => $log->plan_name, 'amount' => (float) $log->payment_price]);
        }

        return response()->json((new RetryOutcome('ok', null, [
            'planName' => $log->plan_name,
            'reason' => $log->failure_reason,
            'code' => $log->failure_code,
            'amount' => (float) $log->payment_price,
            'attempt' => (int) $log->attempt_number,
            'attemptsLeft' => max(0, 3 - (int) $log->attempt_number),
            'expiresAt' => $present->stamp($log->next_retry_at),
        ]))->toArray());
    }

    /** POST /billing/retry/{token} */
    public function process(string $token): JsonResponse
    {
        $log = $this->log($token);
        $outcome = $log ? $this->retry->handle($log, $this->artistId()) : new RetryOutcome('invalid', 'This retry is no longer valid.');

        return response()->json($outcome->toArray());
    }

    private function log(string $token): ?SubscriptionFailureLog
    {
        return strlen($token) >= 20 ? SubscriptionFailureLog::query()->where('retry_token', $token)->first() : null;
    }

    private function artistId(): ?int
    {
        $id = auth()->guard('artists')->id();

        return $id ? (int) $id : null;
    }
}
