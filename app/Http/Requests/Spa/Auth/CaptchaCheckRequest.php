<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

/** POST /auth/captcha/check (MathCaptcha checks the values itself, with its own messages). */
final class CaptchaCheckRequest extends SpaFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['captchaId' => ['nullable', 'string', 'max:64'], 'captchaAnswer' => ['nullable', 'max:8']];
    }
}
