<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Auth;

use App\Domain\Auth\Actions\RegisterCustomer;
use App\Domain\Auth\Actions\SendVerificationCode;
use App\Domain\Auth\Actions\VerifyEmail;
use App\Domain\Auth\Services\AttemptLimiter;
use App\Domain\Auth\Services\AuthUserPresenter;
use App\Domain\Auth\Services\MathCaptcha;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Auth\RegisterRequest;
use App\Http\Requests\Spa\Auth\SendCodeRequest;
use App\Http\Requests\Spa\Auth\UsernameAvailableRequest;
use App\Http\Requests\Spa\Auth\VerifyEmailRequest;
use App\Http\Resources\Spa\Auth\AuthUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Customer sign-up → /verify-email (tattoome-next /register, /auth/otp/*). */
final class RegisterController extends Controller
{
    public function lookups(): JsonResponse
    {
        $sources = DB::table('lead_source')->orderBy('id')->get()->map(fn (object $l): array => ['id' => $l->id, 'name' => trim((string) $l->lead_source_name)]);

        return response()->json(['leadSources' => $sources]);
    }

    public function usernameAvailable(UsernameAvailableRequest $request): JsonResponse
    {
        return response()->json(['available' => ! User::query()->where('username', trim((string) $request->query('username')))->exists()]);
    }

    public function register(RegisterRequest $request, MathCaptcha $captcha, RegisterCustomer $register): JsonResponse
    {
        $captcha->verify($request->input('captchaId'), $request->input('captchaAnswer'));
        $request->assertOtherLeadSource();
        $issued = $register->handle($request->validated(), $request->isOtherLeadSource());

        return response()->json(['email' => $request->input('email'), 'resendIn' => $issued->resendIn]);
    }

    public function sendOtp(SendCodeRequest $request, SendVerificationCode $send): JsonResponse
    {
        return response()->json(['sent' => true, 'resendIn' => $send->handle((string) $request->input('email'))->resendIn]);
    }

    public function verifyEmail(VerifyEmailRequest $request, AttemptLimiter $limiter, VerifyEmail $verify, AuthUserPresenter $presenter): JsonResponse
    {
        $limiter->hit('verify-email:ip:'.$request->ip(), 20, 900, 'Too many attempts. Please wait and try again.');
        $verify->handle($request, (string) $request->input('email'), (string) $request->input('code'));

        return (new AuthUserResource($presenter->current($request)))->response();
    }
}
