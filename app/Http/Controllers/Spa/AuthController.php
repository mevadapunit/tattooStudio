<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa;

use App\Domain\Auth\Actions\AttemptPasswordLogin;
use App\Domain\Auth\Actions\AttemptStudioAdminLogin;
use App\Domain\Auth\Actions\LegacyPasswordReset;
use App\Domain\Auth\Enums\LoginRole;
use App\Domain\Auth\Services\AuthUserPresenter;
use App\Domain\Auth\Services\SessionAuthenticator;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Auth\LegacyForgotPasswordRequest;
use App\Http\Requests\Spa\Auth\LegacyResetPasswordRequest;
use App\Http\Requests\Spa\Auth\LoginRequest;
use App\Http\Resources\Spa\Auth\AuthUserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Session auth for the Vue SPA: /me, /login (email or username, lockout, two-step challenge, Studio
 * Admin), /logout and the older emailed-link password reset. Logic lives in App\Domain\Auth.
 */
final class AuthController extends Controller
{
    public function __construct(private readonly AuthUserPresenter $presenter) {}

    public function me(Request $request): JsonResponse
    {
        return (new AuthUserResource($this->presenter->current($request)))->response();
    }

    /**
     * Two-step accounts get `{ twoFactorRequired, challenge, methods, emailHint }` instead of a session;
     * finish with POST /auth/login/2fa.
     */
    public function login(LoginRequest $request, AttemptPasswordLogin $password, AttemptStudioAdminLogin $studio): JsonResponse
    {
        if ($request->loginRole() === LoginRole::Studio) {
            $studio->handle($request, strtolower($request->identifier()), (string) $request->input('password'));

            return (new AuthUserResource($this->presenter->current($request)))->response();
        }

        $outcome = $password->handle($request, $request->identifier(), (string) $request->input('password'), $request->loginRole(), $request->boolean('remember'));
        if ($outcome->twoFactor) {
            return response()->json(['twoFactorRequired' => true] + $outcome->twoFactor);
        }

        return (new AuthUserResource($this->presenter->current($request)))->response();
    }

    public function logout(Request $request, SessionAuthenticator $sessions): JsonResponse
    {
        $sessions->signOut($request);

        return response()->json(['ok' => true]);
    }

    public function forgotPassword(LegacyForgotPasswordRequest $request, LegacyPasswordReset $reset): JsonResponse
    {
        $reset->sendLink((string) $request->input('role'), (string) $request->input('email'));

        return response()->json(['ok' => true, 'message' => 'A password reset link has been sent to your email. This link will expire in 10 minutes.']);
    }

    public function resetPassword(LegacyResetPasswordRequest $request, LegacyPasswordReset $reset): JsonResponse
    {
        $reset->reset((string) $request->input('code'), (string) $request->input('password'));

        return response()->json(['ok' => true, 'message' => 'Your password has been reset successfully.']);
    }
}
