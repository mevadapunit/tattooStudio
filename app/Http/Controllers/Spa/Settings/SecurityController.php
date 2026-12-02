<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Settings;

use App\Domain\Auth\Actions\ChangePassword;
use App\Domain\Auth\Exceptions\AuthFailure;
use App\Domain\Auth\Services\AttemptLimiter;
use App\Domain\Auth\Services\SessionRegistry;
use App\Domain\Auth\Services\TrustedDevices;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Auth\ChangePasswordRequest;
use App\Http\Requests\Spa\Auth\RevokeSessionsRequest;
use App\Http\Resources\Spa\Auth\UserSessionResource;
use App\Models\Spa\Auth\UserSession;
use App\Policies\UserSessionPolicy;
use App\Spa\SpaSession;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Settings: change password, and "Where you're signed in" (list and sign out devices). */
final class SecurityController extends Controller
{
    private const MOBILE = ['iPhone', 'iPad', 'Android', 'Mobile'];

    private const SORTS = ['lastUsedAt' => 'last_used_at', 'createdAt' => 'created_at', 'expiresAt' => 'last_used_at', 'ip' => 'ip'];

    public function __construct(private readonly SessionRegistry $registry) {}

    public function changePassword(ChangePasswordRequest $request, AttemptLimiter $limiter, Hasher $hasher, ChangePassword $change): JsonResponse
    {
        $user = $request->actor();
        $limiter->hit("pw-change:{$user->id}", 20, 900, 'Too many attempts. Please wait and try again.');
        if (! $hasher->check((string) $request->input('currentPassword'), (string) $user->password)) {
            throw new AuthFailure(response()->json(['message' => 'Current password is incorrect.', 'errors' => ['currentPassword' => ['Incorrect password']]], 422));
        }
        $change->handle($request, $user, (string) $request->input('password'));

        return response()->json(['ok' => true]);
    }

    /** Paged: ?q= (browser or IP), ?device=mobile|desktop, ?sort=-lastUsedAt. */
    public function sessions(Request $request): JsonResponse
    {
        $user = SpaSession::user();
        $query = $this->registry->active($user->id);
        $this->filter($query, trim((string) $request->query('q')), (string) $request->query('device'));

        $sort = (string) $request->query('sort', '-lastUsedAt');
        $query->orderBy(self::SORTS[ltrim($sort, '-')] ?? 'last_used_at', str_starts_with($sort, '-') ? 'desc' : 'asc');
        $page = $query->paginate(min(100, max(5, $request->integer('pageSize', 20))), ['*'], 'page', max(1, $request->integer('page', 1)));

        return response()->json([
            'data' => UserSessionResource::collection($page->getCollection())->resolve($request),
            'meta' => ['page' => $page->currentPage(), 'pageSize' => $page->perPage(), 'total' => $page->total(), 'lastPage' => $page->lastPage()],
        ]);
    }

    /** Sign out the chosen devices, or every other device (`all`, which also forgets remembered browsers). */
    public function revoke(RevokeSessionsRequest $request, TrustedDevices $trusted): JsonResponse
    {
        $user = $request->actor();
        $all = $request->everyOtherDevice();
        $count = $this->registry->revokeSelected($request, $user->id, $all ? null : (array) $request->input('ids', []));
        if ($all) {
            $trusted->forget($user->id);
        }

        return response()->json(['ok' => true, 'count' => $count]);
    }

    public function destroy(Request $request, string $id, UserSessionPolicy $policy): JsonResponse
    {
        $row = UserSession::query()->whereKey($id)->whereNull('revoked_at')->first();
        if ($row && $policy->revoke(SpaSession::user(), $row) && $row->id !== $this->registry->currentId($request)) {
            $this->registry->revoke([$row], $request->session()->getId());
        }

        return response()->json(['ok' => true]);
    }

    /** @param Builder<UserSession> $query */
    private function filter(Builder $query, string $q, string $device): void
    {
        if ($q !== '') {
            $query->where(fn (Builder $w) => $w->where('user_agent', 'like', "%{$q}%")->orWhere('ip', 'like', "%{$q}%"));
        }
        if ($device === 'mobile') {
            $query->where(function (Builder $w): void {
                foreach (self::MOBILE as $m) {
                    $w->orWhere('user_agent', 'like', "%{$m}%");
                }
            });
        } elseif ($device === 'desktop') {
            foreach (self::MOBILE as $m) {
                $query->where(fn (Builder $w) => $w->whereNull('user_agent')->orWhere('user_agent', 'not like', "%{$m}%"));
            }
        }
    }
}
