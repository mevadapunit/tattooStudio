<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class MultiAuth
{
    public function handle(Request $request, Closure $next, ...$guards)
    {
        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                return $next($request);
            }
        }

        // Redirect to the appropriate login page with the redirect parameter
        $loginRoute = match ($guards[0] ?? null) {
            'artists' => 'artistLogin',
            'admin'   => 'adminLogin',
            'sales'   => 'salesLogin',
            default   => 'homeadmin',
        };
        //return redirect()->route('homeadmin'); // Or your login route
        return redirect()->route($loginRoute, ['redirect' => urlencode(url()->current())]);
    }



}
