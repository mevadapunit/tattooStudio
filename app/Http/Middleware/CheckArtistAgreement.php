<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckArtistAgreement
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::guard('artists')->check()) {
            $artist = Auth::guard('artists')->user();

            if ($artist->artist_verified !== 'Verified') {
                if (!$request->routeIs('artist.agreement.show') && !$request->routeIs('artist.agreement.store')) {
                    return redirect()->route('artist.agreement.show');
                }
            }
        }

        return $next($request);
    }
}