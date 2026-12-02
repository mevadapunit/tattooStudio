<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Auth;

use App\Domain\Auth\Services\MathCaptcha;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Auth\CaptchaCheckRequest;
use Illuminate\Http\JsonResponse;

/** GET /auth/captcha (new math question) and POST /auth/captcha/check (early check). */
final class CaptchaController extends Controller
{
    public function __construct(private readonly MathCaptcha $captcha) {}

    public function show(): JsonResponse
    {
        return response()->json($this->captcha->create());
    }

    public function check(CaptchaCheckRequest $request): JsonResponse
    {
        $this->captcha->precheck($request->input('captchaId'), $request->input('captchaAnswer'));

        return response()->json(['ok' => true]);
    }
}
