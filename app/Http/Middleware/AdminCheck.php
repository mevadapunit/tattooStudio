<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminCheck
{
    protected array $adminOnlyPaths = [
        'admin/subscription-failure-logs',
        'admin/subscription-success-logs',
        'admin/conventions',
        'admin/tutorials',
        'admin/artist-requests',
        'admin/artist-requests/*',
        'admin/artist-subscriptions',
        'admin/artist-subscriptions/logs',
        'admin/subscription-plans',
        'admin/subscription-plans/features'

    ];

    public function handle(Request $request, Closure $next): Response
    {
        $isAdmin  = Auth::guard('admins')->check();
        $isArtist = Auth::guard('artists')->check();
        $isSales  = Auth::guard('sales')->check();

        if (!$isAdmin && !$isArtist && !$isSales) {
            if ($this->matchesAdminOnlyPath($request)) {
                return redirect()->route('adminLogin')->with('msg', 'Please login first');
            }

            if ($isAdmin) {
                return redirect()->route('adminLogin')->with('msg', 'Please login first');
            }

            return redirect()->route('salesLogin')->with('msg', 'Please login first');
        }

        if ($this->matchesAdminOnlyPath($request) && !$isAdmin) {
            return redirect()->route('adminLogin')->with('msg', 'Please login first');
        }

        return $next($request);
    }

    protected function matchesAdminOnlyPath(Request $request): bool
    {
        foreach ($this->adminOnlyPaths as $path) {
            if ($request->is($path) || $request->is($path . '/*')) {
                return true;
            }
        }
        return false;
    }
}