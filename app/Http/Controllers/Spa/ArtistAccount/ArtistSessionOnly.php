<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\ArtistAccount;

use App\Http\Middleware\SpaAuthenticate;
use App\Spa\SpaSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for the agreement endpoints. They must work while the artist is NOT verified yet, so they
 * can't use `spa.auth:ARTIST`: that reruns CheckArtistAgreement (which only lets the Blade route
 * names artist.agreement.show / .store through) and CheckArtistSubscription, and would answer
 * 409 REDIRECT back to the agreement page. Same rule as the Blade group (auth:artists only,
 * no hold / subscription / agreement check). Front desk (Studio Admin) sessions are refused:
 * only the artist signs.
 */
final class ArtistSessionOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (SpaSession::role() !== 'ARTIST') {
            return SpaSession::role()
                ? SpaAuthenticate::error(403, 'FORBIDDEN', 'Only artists can sign the license agreement.')
                : SpaAuthenticate::error(401, 'UNAUTHENTICATED', 'Please sign in to continue.');
        }
        if (SpaSession::isStudioAdmin()) {
            return SpaAuthenticate::error(403, 'STUDIO_ADMIN', 'The license agreement is signed with the artist account, not Studio Admin.');
        }

        return $next($request);
    }
}
