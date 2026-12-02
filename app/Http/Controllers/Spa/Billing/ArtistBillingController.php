<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Billing;

use App\Domain\Billing\Actions\PurchasePlan;
use App\Domain\Billing\Actions\RetryFailedPayment;
use App\Domain\Billing\Exceptions\BillingFailure;
use App\Domain\Billing\Services\AchBilling;
use App\Domain\Billing\Services\ArtistBillingOverview;
use App\Domain\Billing\Services\BankHistory;
use App\Domain\Billing\Services\FinancialConnections;
use App\Domain\Billing\Services\ReferralCredit;
use App\Domain\Billing\Services\StripeGateway;
use App\Domain\Billing\Support\BillingRules;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Billing\ArtistBillingRequest;
use App\Http\Requests\Spa\Billing\BankRequest;
use App\Http\Requests\Spa\Billing\FcStatusRequest;
use App\Http\Requests\Spa\Billing\SubscribeRequest;
use App\Models\AchDetail;
use App\Models\SubscriptionFailureLog;
use App\Models\SubscriptionPlan;
use App\Services\LimitedPlanService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

/** Artist › Subscription & billing: overview, plan purchase, Limited Access, bank accounts, retry. */
final class ArtistBillingController extends SpaController
{
    /** GET /billing/me */
    public function overview(ArtistBillingRequest $request, ArtistBillingOverview $overview): JsonResponse
    {
        $impersonating = session()->has('admin_id') || session()->has('sales_id');

        return response()->json($overview->build($request->actor(), $impersonating));
    }

    /** GET /billing/preview/{planId}: what the purchase charges today. */
    public function preview(ArtistBillingRequest $request, int $planId, ReferralCredit $credit): JsonResponse
    {
        $plan = SubscriptionPlan::find($planId) ?? throw BillingFailure::notFound('Plan');

        return response()->json($credit->preview((int) $request->actor()->id, (float) $plan->price) + ['startsOn' => Carbon::now(BillingRules::TZ)->toDateString()]);
    }

    /** POST /billing/subscribe { planId } */
    public function subscribe(SubscribeRequest $request, PurchasePlan $purchase): JsonResponse
    {
        return $this->ok($purchase->handle($request->actor(), $request->integer('planId')));
    }

    /** POST /billing/limited: continue on the free Limited Access tier. */
    public function limitedAccess(ArtistBillingRequest $request, LimitedPlanService $limited): JsonResponse
    {
        $id = (int) $request->actor()->id;
        if ($limited->activePaidSubscription($id)) {
            throw BillingFailure::conflict('You already have an active paid plan. Limited Access will be available after it ends.');
        }
        $row = $limited->activate($id) ?? throw BillingFailure::conflict('Unable to activate Limited Access. Please try again.');
        session()->forget('trial_expired');

        return $this->ok(['message' => 'Limited Access activated.', 'subscriptionId' => $row->id]);
    }

    /** POST /billing/bank (Financial Connections account, verified instantly) */
    public function linkBank(BankRequest $request, AchBilling $ach): JsonResponse
    {
        return $this->ok($this->result($ach->linkBank($request->actor(), $request->achFields())));
    }

    /** PUT /billing/bank/{id} */
    public function updateBank(BankRequest $request, int $id, AchBilling $ach): JsonResponse
    {
        return $this->ok($this->result($ach->updateBank($request->actor(), $this->bank($request, $id), $request->achFields())));
    }

    /** POST /billing/bank/{id}/primary */
    public function setPrimary(ArtistBillingRequest $request, int $id): JsonResponse
    {
        $bank = $this->bank($request, $id);
        AchDetail::query()->where('user_id', $bank->user_id)->update(['is_primary' => false]);
        $bank->update(['is_primary' => true]);

        return $this->ok(['message' => "{$bank->bank_name} is now your primary bank."]);
    }

    /** POST /billing/bank/{id}/stop */
    public function stopPayments(ArtistBillingRequest $request, int $id, AchBilling $ach): JsonResponse
    {
        return $this->ok($this->result($ach->stopFuturePayments($request->actor(), $this->bank($request, $id))));
    }

    /** GET /billing/bank/history */
    public function bankHistory(ArtistBillingRequest $request, BankHistory $history): JsonResponse
    {
        return response()->json(['data' => $history->forArtist((int) $request->actor()->id)]);
    }

    /** POST /billing/fc/session */
    public function fcSession(ArtistBillingRequest $request, FinancialConnections $fc): JsonResponse
    {
        return response()->json($fc->start($request->actor()));
    }

    /** POST /billing/fc/status { sessionId } */
    public function fcStatus(FcStatusRequest $request, FinancialConnections $fc): JsonResponse
    {
        return response()->json($fc->status((string) $request->input('sessionId')));
    }

    /** POST /billing/failures/{id}/retry: retry a failed payment from the subscription page. */
    public function retry(ArtistBillingRequest $request, int $id, RetryFailedPayment $retry, StripeGateway $stripe): JsonResponse
    {
        $log = SubscriptionFailureLog::query()->where('user_id', $request->actor()->id)->find($id) ?? throw BillingFailure::notFound('Failed payment');
        if (! $stripe->configured()) {
            throw BillingFailure::of(503, 'STRIPE_UNAVAILABLE', 'Bank payments are temporarily unavailable. Please try again later.');
        }
        $outcome = $retry->handle($log, (int) $request->actor()->id);
        if (! in_array($outcome->state, ['processing', 'redirect'], true)) {
            throw BillingFailure::invalid((string) $outcome->message);
        }

        return $this->ok($outcome->toArray());
    }

    private function bank(ArtistBillingRequest $request, int $id): AchDetail
    {
        return AchDetail::query()->where('user_id', $request->actor()->id)->find($id) ?? throw BillingFailure::notFound('This bank account');
    }

    /**
     * @param  array<string, mixed>  $r  ACH flow result
     * @return array<string, mixed>
     */
    private function result(array $r): array
    {
        if (! ($r['success'] ?? false)) {
            throw BillingFailure::of((int) ($r['status'] ?? 422), 'BILLING_FAILED', (string) ($r['message'] ?? 'Something went wrong.'));
        }
        unset($r['success'], $r['status'], $r['achDetail']);

        return $r;
    }
}
