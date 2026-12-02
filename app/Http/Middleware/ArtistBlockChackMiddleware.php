<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ArtistBlockChackMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $artist = Auth::guard('artists')->user();

        // Not logged in
        if (!$artist) {
            return redirect()->route('artistLogin')
                ->with('msg', 'Please login first');
        }

        // Account is on hold
        if ($artist->account_hold == 1) {
            return redirect()->route('artistblock')
                ->with('msg', 'Your account is blocked');
        }

        return $next($request);
    }
}
