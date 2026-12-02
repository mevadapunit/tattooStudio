<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\Auth\Services\SessionRegistry;
use App\Domain\People\Enums\ActivityAction;
use App\Domain\People\Exceptions\PeopleFailure;
use App\Domain\Spa\Enums\PanelRole;
use App\Http\Controllers\artist\StudioAdminAuthController;
use App\Models\Spa\Auth\UserSession;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;

/**
 * "Sign in as" and "Back to my account".
 *
 * Admin → artist or sales user, sales → only artists they created; no nesting. The original
 * account is parked in the session under the keys the rest of the app already reads:
 * `admin_id` (an admin signed in as someone) or `sales_id` (a sales user signed in as their artist).
 * The original user_sessions row is kept, so switching back doesn't look like a new sign-in.
 */
final class Impersonation
{
    public const ADMIN_KEY = 'admin_id';

    public const SALES_KEY = 'sales_id';

    private const ROW_KEY = 'people_impersonator_row';

    private const GUARDS = ['admins', 'sales', 'artists', 'customers'];

    public function __construct(
        private readonly AuthFactory $auth,
        private readonly Request $request,
        private readonly ActivityLog $activity,
    ) {}

    public function active(): bool
    {
        return $this->request->session()->has(self::ADMIN_KEY) || $this->request->session()->has(self::SALES_KEY);
    }

    /** @return string Where the browser goes next. */
    public function start(User $target): string
    {
        $session = $this->request->session();
        if ($this->active()) {
            throw PeopleFailure::forbidden('Switch back to your own account first.');
        }
        $me = SpaSession::user();
        $role = PanelRole::tryFrom((string) SpaSession::role());
        $allowed = match ($role) {
            PanelRole::Admin => in_array($target->type, ['artist', 'sales'], true),
            PanelRole::Sales => $target->type === 'artist' && (int) $target->created_by === (int) $me?->id,
            default => false,
        };
        if (! $me || ! $allowed || SpaSession::isStudioAdmin()) {
            throw PeopleFailure::notFound('This account');
        }
        if ((string) $target->status === '0') {
            throw PeopleFailure::forbidden("{$target->name}'s account is blocked.");
        }
        if ($target->type === 'artist' && (int) $target->account_hold === 1) {
            throw PeopleFailure::forbidden("{$target->name}'s account is on hold. Release the hold first.");
        }

        $session->put($role === PanelRole::Admin ? self::ADMIN_KEY : self::SALES_KEY, $me->id);
        $session->put(self::ROW_KEY, $session->get(SessionRegistry::ROW_KEY));
        $session->forget([SessionRegistry::ROW_KEY, StudioAdminAuthController::SESSION_KEY]);
        $this->signOutAll();
        $this->auth->guard($target->type === 'sales' ? 'sales' : 'artists')->loginUsingId($target->id);
        $session->migrate(true);

        $this->activity->record(ActivityAction::ImpersonationStart, ActivityLog::ARTIST, (int) $target->id, ['as' => strtoupper((string) $target->type)], $me);

        return '/studio';
    }

    /** @return string Where the browser goes next: the page of the account they were using. */
    public function stop(): string
    {
        $session = $this->request->session();
        $current = SpaSession::user();
        $salesId = $session->get(self::SALES_KEY);
        $adminId = $session->get(self::ADMIN_KEY);
        if (! $current || (! $salesId && ! $adminId)) {
            throw PeopleFailure::of(400, 'BAD_REQUEST', "You're not signed in as someone else.");
        }

        [$guard, $originalId, $type] = $salesId ? ['sales', (int) $salesId, 'sales'] : ['admins', (int) $adminId, 'admin'];
        $original = User::query()->whereKey($originalId)->where('type', $type)->where('status', '!=', 0)->first();

        $this->endImpersonatedRow();
        $parkedRow = $session->pull(self::ROW_KEY);
        $session->forget([self::SALES_KEY, self::ADMIN_KEY, StudioAdminAuthController::SESSION_KEY]);
        $this->signOutAll();

        if (! $original) {
            $session->invalidate();
            throw PeopleFailure::of(401, 'UNAUTHENTICATED', 'Your account is no longer available. Please sign in again.');
        }

        $this->auth->guard($guard)->loginUsingId($original->id);
        if (is_string($parkedRow) && UserSession::query()->whereKey($parkedRow)->whereNull('revoked_at')->exists()) {
            $session->put(SessionRegistry::ROW_KEY, $parkedRow);
        }
        $session->migrate(true);

        $this->activity->record(ActivityAction::ImpersonationStop, ActivityLog::ARTIST, (int) $current->id, [], $original);

        return match (true) {
            $type === 'sales' => "/studio/artists/{$current->id}",
            $current->type === 'sales' => "/admin/sales/{$current->id}",
            default => "/admin/artists/{$current->id}",
        };
    }

    private function signOutAll(): void
    {
        foreach (self::GUARDS as $guard) {
            if ($this->auth->guard($guard)->check()) {
                $this->auth->guard($guard)->logout();
            }
        }
    }

    private function endImpersonatedRow(): void
    {
        $row = $this->request->session()->get(SessionRegistry::ROW_KEY);
        if (is_string($row)) {
            UserSession::query()->whereKey($row)->update(['revoked_at' => now()]);
        }
    }
}
