<?php

namespace App\Http\Middleware;

use App\Http\Controllers\artist\StudioAdminAuthController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Studio Admin sessions (artist's receptionist) may only use Dashboard, Walk In and
 * Appointments (+ the AJAX endpoints those pages need). Everything else is blocked,
 * also when the URL is typed directly. Does nothing for any other login.
 */
class RestrictStudioAdmin
{
    /** Route names a Studio Admin may open (wildcards allowed). */
    public const ALLOWED_ROUTES = [
        // Dashboard + notifications (bell in the header)
        'artists.dashboard',
        'admin.notifications',
        'admin.notifications.*',

        // Walk In
        'artists.getWalkIn',
        'artists.getWalkInArchive',
        'admin.SendLink',
        'admin.getDesignNames',
        'quote.delete',
        'quote.moveToArchives',
        'quote.permanentDelete',
        'artists.convert-customer',
        'admin.sendConsentEmail',

        // Appointments
        'admin.getAppointment',
        'appoinment.getArchives',
        'appoinment.moveToArchives',
        'appointment.delete',
        'appointment.export.ics',
        'admin.updateAppointmentStatus',
        'admin.submit-refund-transaction',
        'artist.appointments.*',
        'artist.available.slots',
        'artist.calendar.events',
        'artists.getAppointmentsByEmail',
        'artist.searchCustomers',
        'artist.customers.search',

        // Artist account on hold: show the same "blocked" page the artist sees
        'artistblock',

        // Login / logout
        // Vue SPA: its endpoints apply the Studio Admin limits themselves.
        'spa',
        'spa-api.*',

        'studioAdminLogin',
        'studioAdmin.*',
        'artist.logout',
    ];

    public static function isStudioAdmin(): bool
    {
        return session()->has(StudioAdminAuthController::SESSION_KEY) && Auth::guard('artists')->check();
    }

    public function handle(Request $request, Closure $next)
    {
        if (!session()->has(StudioAdminAuthController::SESSION_KEY)) {
            return $next($request);
        }

        // Flag left over from an older login (artist logged out / someone else logged in): drop it.
        $flag = session(StudioAdminAuthController::SESSION_KEY);
        if (!Auth::guard('artists')->check() || (int) ($flag['artist_id'] ?? 0) !== (int) Auth::guard('artists')->id()) {
            session()->forget(StudioAdminAuthController::SESSION_KEY);
            return $next($request);
        }

        $route = $request->route();
        $name = $route ? $route->getName() : null;

        // Strict allow-list (many panel routes have no auth middleware, so "public" can't be
        // detected from middleware). Public website pages (public.*) stay reachable.
        // Vue pages and old URLs that now point at them: the Vue router and /spa-api enforce the limits.
        if ($route && ($route->isFallback || ($route->getAction('controller') === \App\Http\Controllers\LegacyRedirectController::class))) {
            return $next($request);
        }

        if ($name && ($request->routeIs(...self::ALLOWED_ROUTES) || str_starts_with($name, 'public.'))) {
            return $next($request);
        }

        $message = 'This section is not available for Studio Admin. You can use Dashboard, Walk In and Appointments.';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        return redirect()->route('artists.dashboard')->with('studio_restricted', $message);
    }
}
