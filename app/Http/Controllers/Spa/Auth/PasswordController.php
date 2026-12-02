<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Auth;

use App\Domain\Auth\Actions\ResetPassword;
use App\Domain\Auth\Actions\SendPasswordResetCode;
use App\Domain\Auth\Services\MathCaptcha;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Auth\ForgotPasswordRequest;
use App\Http\Requests\Spa\Auth\ResetPasswordRequest;
use Illuminate\Http\JsonResponse;

/** Forgot password by emailed code, every role (tattoome-next /auth/password/forgot + /reset). */
final class PasswordController extends Controller
{
    public function forgot(ForgotPasswordRequest $request, MathCaptcha $captcha, SendPasswordResetCode $send): JsonResponse
    {
        $captcha->verify($request->input('captchaId'), $request->input('captchaAnswer'));

        return response()->json(['sent' => true, 'resendIn' => $send->handle((string) $request->input('email'))->resendIn]);
    }

    public function reset(ResetPasswordRequest $request, ResetPassword $reset): JsonResponse
    {
        $reset->handle((string) $request->input('email'), (string) $request->input('code'), (string) $request->input('password'));

        return response()->json(['ok' => true]);
    }
}
