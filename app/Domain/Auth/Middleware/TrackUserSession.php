<?php

declare(strict_types=1);

namespace App\Domain\Auth\Middleware;

use App\Domain\Auth\Services\SessionAuthenticator;
use App\Domain\Auth\Services\SessionRegistry;
use App\Http\Middleware\SpaAuthenticate;
use App\Spa\SpaSession;
use Closure;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps user_sessions current for "Where you're signed in" and signs out browsers whose row was
 * revoked. AuthServiceProvider appends it to the `web` middleware group.
 */
final class TrackUserSession
{
    public function __construct(
        private readonly SessionRegistry $registry,
        private readonly SessionAuthenticator $sessions,
        private readonly AuthFactory $auth,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $guard = $request->hasSession() ? SpaSession::guard() : null;
        if ($guard) {
            $user = $this->auth->guard($guard)->user();
            if (! $this->registry->touch($request, $user, $guard, SpaSession::isStudioAdmin())) {
                $this->sessions->signOut($request);
                if ($request->is('spa-api/*')) {
                    return SpaAuthenticate::error(401, 'UNAUTHENTICATED', 'You were signed out on this device. Please sign in again.');
                }
            }
        }

        return $next($request);
    }
}
