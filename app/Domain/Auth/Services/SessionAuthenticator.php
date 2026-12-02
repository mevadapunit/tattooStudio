<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Enums\AccountType;
use App\Http\Controllers\artist\StudioAdminAuthController;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;

/** Starts and ends sessions on the Blade guards (admins, sales, artists, customers). */
final class SessionAuthenticator
{
    public function __construct(private readonly AuthFactory $auth, private readonly SessionRegistry $registry) {}

    /** Full session for $user after a password, a two-step code or email verification. */
    public function signIn(Request $request, User $user, bool $remembered = false): void
    {
        $this->logoutAll($request);
        $guard = AccountType::from($user->type)->guard();
        $this->auth->guard($guard)->login($user);
        $request->session()->regenerate();
        if ($guard === AccountType::Customer->guard()) {
            // The Blade customer pages read this key (CustomersController::profile).
            $request->session()->put('cust_email', $user->email);
        }
        $this->registry->start($request, $user, $guard, $remembered);
    }

    /** Front desk: the artist's account with the Studio Admin flag (restricted panel). */
    public function signInStudioAdmin(Request $request, User $artist, string $email): void
    {
        $this->logoutAll($request);
        $this->auth->guard(AccountType::Artist->guard())->login($artist);
        $request->session()->regenerate();
        $request->session()->put(StudioAdminAuthController::SESSION_KEY, [
            'artist_id' => $artist->id,
            'email' => $email,
            'logged_in_at' => now('America/Los_Angeles')->toDateTimeString(),
        ]);
        $this->registry->start($request, $artist, AccountType::Artist->guard(), false, true);
    }

    public function logoutAll(Request $request): void
    {
        foreach (array_keys(SpaSession::GUARDS) as $guard) {
            if ($this->auth->guard($guard)->check()) {
                $this->auth->guard($guard)->logout();
            }
        }
        $request->session()->forget(StudioAdminAuthController::SESSION_KEY);
    }

    /** Sign out and drop the session (POST /logout, or a revoked browser). */
    public function signOut(Request $request): void
    {
        $this->registry->end($request);
        $this->logoutAll($request);
        $request->session()->forget(SessionRegistry::ROW_KEY);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
