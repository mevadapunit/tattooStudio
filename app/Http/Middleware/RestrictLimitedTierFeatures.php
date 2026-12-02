<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Subscription;

class RestrictLimitedTierFeatures
{
    /**
     * Blocks routes for artists on Tier L (Limited Access) only.
     * Apply this ONLY to routes that should stay locked for Limited access:
     * Payments, Customers, Manage Expenses, Referrals, Banner, Carousel,
     * Traveling, Meta, Comments.
     *
     * Quotes, Walk-ins, Appointments, and Profile Update should NOT
     * have this middleware - they stay open for Tier L.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('artists')->check()) {
            return $next($request);
        }

        // Admin/Sales impersonation sessions bypass this restriction
        if (session()->has('admin_id') || session()->has('sales_id')) {
            return $next($request);
        }

        $artistId = Auth::guard('artists')->id();

        $isOnLimitedTier = Subscription::where('user_id', $artistId)
            ->where('subscription_id', 4)
            ->where('is_plan_active', 1)
            ->where('tier_state', 'tier_l')
            ->exists();

        // A paid plan that is active (e.g. ACH payment still processing) keeps full access
        if ($isOnLimitedTier && app(\App\Services\LimitedPlanService::class)->activePaidSubscription($artistId)) {
            $isOnLimitedTier = false;
        }

        if ($isOnLimitedTier) {
            $message = 'This feature is not accessible in your current plan. If you want to use it, please upgrade your subscription plan.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            // Send the artist back to where they came from (alert shows on top of that page).
            // Fall back to the subscriptions page on direct access or a reload of this URL.
            $previous = url()->previous();
            $target = ($previous && $previous !== $request->fullUrl() && $previous !== url()->current())
                ? $previous
                : route('admin.subscriptions');

            return redirect()->to($target)->with('plan_restricted', $message);
        }

        return $next($request);
    }
}