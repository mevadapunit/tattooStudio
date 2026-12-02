<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Billing;

use App\Http\Middleware\ArtistBlockChackMiddleware;
use App\Http\Middleware\SpaAuthenticate;
use App\Spa\SpaSession;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for the artist's own billing endpoints. Same as `spa.auth:ARTIST` minus the subscription
 * and agreement checks: the Blade billing routes (admin.subscriptions, /user/ach-details …) only
 * use auth:artists + ArtistBlockChack, because they are where CheckArtistSubscription sends
 * artists. Running that check here would bounce the artist away from the page that fixes it.
 * Front desk (Studio Admin) is denied, like spa.auth without `desk`.
 */
final class ArtistBillingGate
{
    public function handle(Request $request, Closure $next): Response
    {
        $role = SpaSession::role();
        if (! $role) {
            return SpaAuthenticate::error(401, 'UNAUTHENTICATED', 'Please sign in to continue.');
        }
        if ($role !== 'ARTIST') {
            return SpaAuthenticate::error(403, 'FORBIDDEN', 'You do not have access to this area.');
        }
        if (SpaSession::isStudioAdmin()) {
            return SpaAuthenticate::error(403, 'STUDIO_ADMIN', 'This section is not available for Studio Admin. You can use Dashboard, Walk-ins and Appointments.');
        }

        $response = app(ArtistBlockChackMiddleware::class)->handle($request, $next);
        if ($response instanceof RedirectResponse) {
            $message = session('msg') ?: 'Please finish this step in your account first.';

            return SpaAuthenticate::error(409, 'REDIRECT', is_string($message) ? $message : 'Action required.', ['redirect' => $response->getTargetUrl()]);
        }

        return $response;
    }
}
