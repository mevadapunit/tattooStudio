<?php

namespace App\Spa;

use App\Http\Controllers\artist\StudioAdminAuthController;
use App\Models\Subscription;
use App\Models\User;
use App\Services\LimitedPlanService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

/**
 * Who is signed in, seen from the Vue SPA.
 *
 * The SPA shares the Blade app's session guards (admins, sales, artists, customers), so a login
 * in either one is a login in both. This class maps a guard to the SPA's role names.
 */
class SpaSession
{
    /** Guard => SPA role. Checked in this order. */
    public const GUARDS = [
        'admins' => 'ADMIN',
        'sales' => 'SALES',
        'artists' => 'ARTIST',
        'customers' => 'CUSTOMER',
    ];

    /** Login screen slug => [guard, users.type]. */
    public const LOGIN_ROLES = [
        'admin' => ['admins', 'admin'],
        'sales' => ['sales', 'sales'],
        'artist' => ['artists', 'artist'],
        'customer' => ['customers', 'customer'],
    ];

    public static function guard(): ?string
    {
        foreach (array_keys(self::GUARDS) as $guard) {
            if (Auth::guard($guard)->check()) {
                return $guard;
            }
        }

        return null;
    }

    public static function role(): ?string
    {
        $guard = self::guard();

        return $guard ? self::GUARDS[$guard] : null;
    }

    public static function user(): ?User
    {
        $guard = self::guard();

        return $guard ? Auth::guard($guard)->user() : null;
    }

    public static function isStudioAdmin(): bool
    {
        $flag = session(StudioAdminAuthController::SESSION_KEY);

        return $flag && Auth::guard('artists')->check()
            && (int) ($flag['artist_id'] ?? 0) === (int) Auth::guard('artists')->id();
    }

    public static function avatarUrl(?User $user): ?string
    {
        if (! $user || empty($user->profile_image)) {
            return null;
        }
        $path = 'storage/ProfileImage/'.$user->profile_image;

        return File::exists(public_path($path)) ? asset($path) : null;
    }

    /** The payload behind GET /spa-api/me. */
    public static function payload(): ?array
    {
        $user = self::user();
        if (! $user) {
            return null;
        }
        $role = self::role();
        $studioAdmin = self::isStudioAdmin();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'role' => $role,
            'studioAdmin' => $studioAdmin,
            'revertUrl' => self::revertUrl(),
            'avatarUrl' => self::avatarUrl($user),
            'nav' => SpaNav::for($role, $studioAdmin),
            'agreementSigned' => $role === 'ARTIST' ? $user->artist_verified === 'Verified' : null,
            'impersonated' => session()->has('admin_id') || session()->has('sales_id'),
            'plan' => self::plan($user, $role, $studioAdmin),
        ];
    }

    /** Plan-gated features (legacy restrict.limited.tier): locked only for a Limited Access artist signed in as themselves. */
    public const LIMITED_FEATURES = ['payments', 'customers', 'expenses', 'referrals', 'banners', 'carousel', 'travel', 'social', 'comments'];

    public static function plan(User $user, string $role, bool $studioAdmin): array
    {
        if ($role !== 'ARTIST' || $studioAdmin || session()->has('admin_id') || session()->has('sales_id')) {
            return ['limited' => false, 'locked' => []];
        }
        $limited = Subscription::where('user_id', $user->id)->where('subscription_id', 4)
            ->where('is_plan_active', 1)->where('tier_state', 'tier_l')->exists();
        if ($limited && app(LimitedPlanService::class)->activePaidSubscription($user->id)) {
            $limited = false;
        }

        return [
            'limited' => $limited,
            'locked' => $limited ? self::LIMITED_FEATURES : [],
            'message' => $limited ? 'This feature is not accessible in your current plan. If you want to use it, please upgrade your subscription plan.' : null,
        ];
    }

    /** "Back to my account" link while an admin or sales person is signed in as someone else. */
    private static function revertUrl(): ?string
    {
        if (session()->has('sales_id')) {
            return url('/spa-api/people/revert?to=sales');
        }
        if (session()->has('admin_id')) {
            return url('/spa-api/people/revert');
        }

        return null;
    }
}
