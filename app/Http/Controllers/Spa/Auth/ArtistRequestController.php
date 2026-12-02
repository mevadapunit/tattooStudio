<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Auth;

use App\Domain\Auth\Actions\SubmitArtistRequest;
use App\Domain\Auth\Services\MathCaptcha;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Auth\ArtistRequestRequest;
use Illuminate\Http\JsonResponse;

/** /join-as-artist: artist account request (honeypot answers ok without saving). */
final class ArtistRequestController extends Controller
{
    public function store(ArtistRequestRequest $request, MathCaptcha $captcha, SubmitArtistRequest $submit): JsonResponse
    {
        if (! $request->isBot()) {
            $captcha->verify($request->input('captchaId'), $request->input('captchaAnswer'));
            $submit->handle($request->validated());
        }

        return response()->json(['ok' => true]);
    }
}
