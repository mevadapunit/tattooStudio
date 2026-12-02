<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Artists;

use App\Domain\People\Exceptions\PeopleFailure;
use App\Domain\People\Services\Impersonation;
use App\Http\Controllers\Spa\SpaController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * "Back to my account" after "Sign in as": restores the admin (or the sales user who signed in as
 * one of their artists). No role gate: the session is whoever they are signed in as, and the
 * artist panel's own checks must not block it.
 *
 * - POST /spa-api/people/revert answers `{ redirect }` for SPA code.
 * - GET  /spa-api/people/revert is the `revertUrl` the shell banner links to: it switches back and
 *   redirects to the account they were using (`?to=sales` only tells the banner whose account it is).
 */
final class ImpersonationController extends SpaController
{
    public function revert(Impersonation $impersonation): JsonResponse
    {
        return $this->ok(['redirect' => $impersonation->stop()]);
    }

    public function revertAndRedirect(Impersonation $impersonation): RedirectResponse
    {
        try {
            return redirect($impersonation->stop());
        } catch (PeopleFailure) {
            return redirect('/sign-in');
        }
    }
}
