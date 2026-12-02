<?php

namespace App\Http\Middleware;

use App\Spa\SpaSession;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for /spa-api routes: `spa.auth:ADMIN,SALES` lets those roles through and answers JSON
 * (never a redirect) otherwise. Add `desk` to also allow front-desk (Studio Admin) sessions,
 * which are otherwise denied: `spa.auth:desk`, `spa.auth:ARTIST,SALES,desk`.
 *
 * Artist sessions also run the Blade app's own artist middleware (account hold, agreement,
 * subscription), so the SPA applies exactly the same rules and side effects. Their redirects
 * become `409 { error: { code: "REDIRECT", redirect } }`, which the SPA follows with a full
 * page load into the existing Blade screen.
 */
class SpaAuthenticate
{
    private const ARTIST_CHAIN = [
        ArtistBlockChackMiddleware::class,
        CheckArtistSubscription::class,
        CheckArtistAgreement::class,
    ];

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = SpaSession::role();
        // "desk" is not a role: it lets a front-desk (Studio Admin) session through. `spa.auth:desk`
        // = every role + front desk; `spa.auth:ARTIST,SALES,desk` = those roles + front desk.
        $desk = in_array('desk', $roles, true) || ($request->route()?->defaults['studioAdmin'] ?? false);
        $roles = array_values(array_diff($roles, ['desk']));

        if (!$role) {
            return self::error(401, 'UNAUTHENTICATED', 'Please sign in to continue.');
        }
        if ($roles && !in_array($role, $roles, true)) {
            return self::error(403, 'FORBIDDEN', 'You do not have access to this area.');
        }

        // Front desk (Studio Admin) is default-deny: only `spa.auth:…,desk` routes.
        if ($role === 'ARTIST' && SpaSession::isStudioAdmin() && !$desk) {
            return self::error(403, 'STUDIO_ADMIN', 'This section is not available for Studio Admin. You can use Dashboard, Walk-ins and Appointments.');
        }

        if ($role === 'ARTIST') {
            return $this->throughArtistChain($request, $next);
        }

        return $next($request);
    }

    private function throughArtistChain(Request $request, Closure $next): Response
    {
        $pipeline = array_reduce(
            array_reverse(self::ARTIST_CHAIN),
            fn (Closure $carry, string $class) => fn (Request $req) => app($class)->handle($req, $carry),
            $next,
        );

        $response = $pipeline($request);

        if ($response instanceof RedirectResponse) {
            $message = session('msg') ?: 'Please finish this step in your account first.';
            return self::error(409, 'REDIRECT', is_string($message) ? $message : 'Action required.', [
                'redirect' => $response->getTargetUrl(),
            ]);
        }

        return $response;
    }

    public static function error(int $status, string $code, string $message, array $meta = []): Response
    {
        return response()->json(['error' => array_filter([
            'code' => $code,
            'message' => $message,
            'meta' => $meta ?: null,
        ])], $status);
    }
}
