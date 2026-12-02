<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Auth;

use App\Domain\Auth\Actions\CompleteTwoStepLogin;
use App\Domain\Auth\Actions\SendTwoStepLoginCode;
use App\Domain\Auth\Services\AuthUserPresenter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Auth\ChallengeRequest;
use App\Http\Requests\Spa\Auth\TwoStepLoginRequest;
use App\Http\Resources\Spa\Auth\AuthUserResource;
use Illuminate\Http\JsonResponse;

/** Second sign-in step (POST /auth/login/2fa) and "Email me a code" (/auth/login/2fa/email). */
final class TwoStepLoginController extends Controller
{
    public function verify(TwoStepLoginRequest $request, CompleteTwoStepLogin $complete, AuthUserPresenter $presenter): JsonResponse
    {
        $result = $complete->handle($request, (string) $request->input('challenge'), $request->code());
        $resource = new AuthUserResource($presenter->current($request));
        if ($result->backupCodesLeft !== null) {
            $resource->additional(['backupCodesLeft' => $result->backupCodesLeft]);
        }

        return $resource->response();
    }

    public function email(ChallengeRequest $request, SendTwoStepLoginCode $send): JsonResponse
    {
        return response()->json($send->handle((string) $request->input('challenge'))->toArray());
    }
}
