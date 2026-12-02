<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Support\DeviceName;
use App\Models\Spa\Auth\UserSession;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * "Where you're signed in" on top of Laravel's file sessions.
 *
 *  - Each sign-in writes a user_sessions row (random public id, the Laravel session id, IP, browser)
 *    and keeps the row id in the session under ROW_KEY.
 *  - TrackUserSession (web middleware) calls touch() on each request: it adopts sessions that started
 *    elsewhere (Blade logins), refreshes last_used_at once a minute and follows session id changes;
 *    a revoked row signs that browser out.
 *  - Revoking destroys the Laravel session through the session handler (the file is deleted), so the
 *    browser is signed out on its next request even without the middleware.
 *  - A row is active while last_used_at + SESSION_LIFETIME is in the future.
 */
final class SessionRegistry
{
    public const ROW_KEY = 'tm_session_row';

    public function __construct(private readonly SessionManager $sessions, private readonly AuthMailer $mailer) {}

    public function start(Request $request, User $user, string $guard, bool $remembered = false, bool $studioAdmin = false): UserSession
    {
        $loginAs = $this->loginAs($request);
        if (! $studioAdmin && ! $loginAs) {
            $this->alertIfNew($request, $user);
        }
        $row = UserSession::query()->create([
            'id' => Str::random(32),
            'user_id' => $user->id,
            'guard' => $guard,
            'session_id' => $request->session()->getId(),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
            'remembered' => $remembered,
            'login_as' => $loginAs,
            'studio_admin' => $studioAdmin,
            'created_at' => now(),
            'last_used_at' => now(),
        ]);
        $request->session()->put(self::ROW_KEY, $row->id);

        return $row;
    }

    /** False when this browser's row was revoked (the caller signs it out). */
    public function touch(Request $request, User $user, string $guard, bool $studioAdmin): bool
    {
        $id = $request->session()->get(self::ROW_KEY);
        $row = is_string($id) ? UserSession::query()->find($id) : null;
        if ($row?->revoked_at) {
            return false;
        }
        if (! $row || (int) $row->user_id !== (int) $user->id) {
            $this->start($request, $user, $guard, false, $studioAdmin);

            return true;
        }
        $sid = $request->session()->getId();
        if ($row->session_id !== $sid || ! $row->last_used_at || $row->last_used_at->lt(now()->subMinute())) {
            $row->update(['session_id' => $sid, 'last_used_at' => now(), 'ip' => $request->ip()]);
        }

        return true;
    }

    public function currentId(Request $request): ?string
    {
        $id = $request->session()->get(self::ROW_KEY);

        return is_string($id) ? $id : null;
    }

    public function lifetimeMinutes(): int
    {
        return (int) config('session.lifetime', 120);
    }

    public function expiresAt(UserSession $row): ?CarbonImmutable
    {
        return $row->last_used_at ? CarbonImmutable::parse($row->last_used_at)->addMinutes($this->lifetimeMinutes()) : null;
    }

    /** @return Builder<UserSession> */
    public function active(int $userId): Builder
    {
        return UserSession::query()->where('user_id', $userId)->whereNull('revoked_at')
            ->where('last_used_at', '>', now()->subMinutes($this->lifetimeMinutes()));
    }

    /** @param iterable<UserSession> $rows */
    public function revoke(iterable $rows, ?string $keepSessionId = null): int
    {
        $handler = $this->sessions->driver()->getHandler();
        $n = 0;
        foreach ($rows as $row) {
            if ($row->session_id && $row->session_id !== $keepSessionId) {
                $handler->destroy($row->session_id);
            }
            $row->update(['revoked_at' => now()]);
            $n++;
        }

        return $n;
    }

    /** Every browser of the user except this one. */
    public function revokeOthers(Request $request, int $userId): int
    {
        $current = $this->currentId($request);

        return $this->revoke($this->open($userId)->when($current, fn (Builder $q) => $q->where('id', '!=', $current))->get(), $request->session()->getId());
    }

    /** Selected rows (never this browser), or all others when $ids is null. */
    public function revokeSelected(Request $request, int $userId, ?array $ids): int
    {
        $current = $this->currentId($request);
        $rows = $this->open($userId)
            ->when($ids !== null, fn (Builder $q) => $q->whereIn('id', $ids))
            ->when($current, fn (Builder $q) => $q->where('id', '!=', $current))
            ->get();

        return $this->revoke($rows, $request->session()->getId());
    }

    public function revokeAll(int $userId): int
    {
        return $this->revoke($this->open($userId)->get());
    }

    public function end(Request $request): void
    {
        $id = $this->currentId($request);
        if ($id) {
            UserSession::query()->whereKey($id)->update(['revoked_at' => now()]);
        }
    }

    /** @return Builder<UserSession> */
    private function open(int $userId): Builder
    {
        return UserSession::query()->where('user_id', $userId)->whereNull('revoked_at');
    }

    private function loginAs(Request $request): bool
    {
        return $request->session()->has('admin_id') || $request->session()->has('sales_id');
    }

    /** Email "New sign-in" when this browser + IP wasn't among the last 20 sign-ins (nothing on the first). */
    private function alertIfNew(Request $request, User $user): void
    {
        /** @var Collection<int, UserSession> $rows */
        $rows = UserSession::query()->where('user_id', $user->id)->where('login_as', false)->where('studio_admin', false)
            ->latest('created_at')->limit(20)->get(['ip', 'user_agent']);
        if ($rows->isEmpty()) {
            return;
        }
        $device = DeviceName::from($request->userAgent());
        if ($rows->contains(fn (UserSession $r): bool => $r->ip === $request->ip() && DeviceName::from($r->user_agent) === $device)) {
            return;
        }
        $when = CarbonImmutable::now('America/Los_Angeles')->format('M j, Y, g:i A T');
        $this->mailer->newSignIn($user->email, $user->name, $when, $device, (string) $request->ip());
    }
}
