<?php

namespace App\Http\Middleware;

use Closure;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Subscription;
use App\Services\LimitedPlanService;
use Illuminate\Support\Facades\Log;

class CheckArtistSubscription
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('artists')->check()) {
            return $next($request);
        }

        $artistId = Auth::guard('artists')->id();

        // Log::info('========== CHECK ARTIST SUBSCRIPTION ==========');
        // Log::info('Artist ID: ' . $artistId);

        if (!session()->has('admin_id') && !session()->has('sales_id')) {

            // Log::info('Checking active subscription for artist: ' . $artistId);

            $hasActiveSubscription = Subscription::where('user_id', $artistId)
            ->where('is_plan_active', 1)
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->whereIn('status', ['Paid', 'Active', 'Processing Payment', 'Renew', 'Limited'])
                        ->where('expires_at', '>', Carbon::now('America/Los_Angeles'));
                })
                    ->orWhere(function ($q) {
                        $q->where('subscription_id', 4)
                        ->where('expires_at', '>', Carbon::now('America/Los_Angeles'));
                    });
            })
            ->exists();

            // Log::info('Has active subscription: ' . ($hasActiveSubscription ? 'YES' : 'NO'));

            if (!$hasActiveSubscription) {
                // No usable plan (trial/free plan or paid plan expired, or never had one):
                // put the artist on Limited Access by default instead of blocking them.
                $limited = app(LimitedPlanService::class)->ensureDefaultPlan($artistId);
                if ($limited) {
                    session()->forget('trial_expired');
                    $notice = 'You do not have an active plan, so you have been moved to the Limited Access plan. Upgrade your subscription anytime to unlock all features.';
                    ($request->ajax() || $request->wantsJson())
                        ? session()->flash('plan_notice', $notice)
                        : session()->now('plan_notice', $notice);
                    return $next($request);
                }

                // Log::info('No active subscription, checking for expired free plan...');

                $freePlanSub = Subscription::where('user_id', $artistId)
                    ->where('subscription_id', 4)
                    ->where('is_plan_active', 1)
                    ->where(function($q) {
                        $q->where('expires_at', '<=', Carbon::now('America/Los_Angeles'))
                          ->orWhereNull('expires_at');
                    })
                    ->latest()
                    ->first();

                // Log::info('Free plan sub found: ' . ($freePlanSub ? 'YES' : 'NO'));

                if ($freePlanSub) {
                    // Log::info('Free plan details:', [
                    //     'id' => $freePlanSub->id,
                    //     'plan_name' => $freePlanSub->plan_name,
                    //     'status' => $freePlanSub->status,
                    //     'tier_state' => $freePlanSub->tier_state,
                    //     'expires_at' => $freePlanSub->expires_at,
                    //     'is_plan_active' => $freePlanSub->is_plan_active,
                    // ]);

                    if ($freePlanSub->tier_state === 'tier_l') {
                        Log::info('User already on Tier L, allowing request');
                        return $next($request);
                    }

                    if ($freePlanSub->tier_state !== 'tier_t') {
                        // Log::info('Setting tier_state to tier_t');
                        $freePlanSub->update([
                            'tier_state' => 'tier_t',
                        ]);
                        // Log::info('tier_state updated to: ' . $freePlanSub->fresh()->tier_state);
                    } else {
                        // Log::info('tier_state already tier_t');
                    }

                    // Log::info('Redirecting to admin.subscriptions with trial_e  xpired');
                    return redirect()->route('admin.subscriptions')->with('trial_expired', true);
                }

                // Log::info('No free plan found, redirecting to artist.ach.details');
                return redirect()->route('artist.ach.details');
            }

            // Log::info('Has active subscription, allowing request');
        } else {
            // Log::info('Admin/Sales session detected, bypassing');
        }

        return $next($request);
    }
}