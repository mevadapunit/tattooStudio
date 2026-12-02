<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Site;

use App\Domain\Site\Actions\SubmitJoke;
use App\Domain\Site\Services\MathCaptcha;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Site\SubmitJokeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

/** tattoome.net/jokes "Funny Submittal" form: security question and submit (public, throttled). */
final class JokeController extends SpaController
{
    public function __construct(private readonly MathCaptcha $captcha, private readonly SubmitJoke $submit) {}

    public function captcha(): JsonResponse
    {
        return response()->json($this->captcha->issue());
    }

    public function store(SubmitJokeRequest $request): JsonResponse
    {
        if ($request->isSpam()) {
            Log::warning('site joke form: honeypot filled, submission dropped');

            return $this->ok();
        }
        if (! $this->captcha->check((string) $request->validated('captchaId'), (string) $request->validated('captchaAnswer'))) {
            return response()->json(['message' => 'Wrong answer. Please try the new question.', 'errors' => ['captchaAnswer' => ['Wrong answer. Please try the new question.']]], 422);
        }
        $this->submit->handle((string) $request->validated('firstName'), (string) $request->validated('lastName'), trim((string) $request->validated('email')), (string) ($request->validated('message') ?? ''));

        return $this->ok();
    }
}
