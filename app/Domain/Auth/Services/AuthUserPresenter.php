<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Http\Request;

/** The signed-in user for /me and every sign-in: SpaSession::payload() plus sign-in security flags. */
final class AuthUserPresenter
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    /** @return array<string, mixed>|null */
    public function current(Request $request): ?array
    {
        $base = SpaSession::payload();
        $sessionUser = SpaSession::user();
        if (! $base || ! $sessionUser) {
            return $base;
        }
        $user = User::query()->find($sessionUser->id) ?? $sessionUser;
        $impersonated = $request->session()->has('admin_id') || $request->session()->has('sales_id');
        $required = $this->twoFactor->requiredFor($base['role']);

        return $base + [
            'phone' => $user->phone,
            'emailVerified' => ! $user->email_verification_pending,
            'twoFactorEnabled' => (bool) $user->two_factor_enabled_at,
            'twoFactorRequired' => $required,
            'twoFactorSetupRequired' => $required && ! $user->two_factor_enabled_at && ! $impersonated && ! $base['studioAdmin'],
            'impersonating' => $impersonated,
            'createdAt' => $user->created_at?->format('Y-m-d\TH:i:s'),
        ];
    }
}
