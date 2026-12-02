<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Settings;

use App\Domain\Auth\Enums\OtpPurpose;
use App\Domain\Auth\Services\AttemptLimiter;
use App\Domain\Auth\Services\AuthUserPresenter;
use App\Domain\Auth\Services\TwoFactorService;
use App\Domain\Auth\Services\TwoFactorSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Auth\ConfirmTwoFactorRequest;
use App\Http\Requests\Spa\Auth\EnableAppRequest;
use App\Http\Requests\Spa\Auth\EnableEmailRequest;
use App\Http\Requests\Spa\Auth\TwoFactorRequest;
use App\Http\Resources\Spa\Auth\TwoFactorStatusResource;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Settings › Two-step login (tattoome-next /auth/2fa/*). */
final class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TwoFactorSettings $settings,
        private readonly AuthUserPresenter $presenter,
        private readonly AttemptLimiter $limiter,
    ) {}

    public function status(): JsonResponse
    {
        return (new TwoFactorStatusResource($this->fresh(SpaSession::user()), SpaSession::role()))->response();
    }

    public function setup(TwoFactorRequest $request): JsonResponse
    {
        return response()->json($this->settings->startAppSetup($this->owner($request)));
    }

    public function enable(EnableAppRequest $request): JsonResponse
    {
        $codes = $this->settings->enableApp($this->owner($request), (string) $request->input('code'), (string) $request->input('password'), $request->input('currentCode'));

        return response()->json(['backupCodes' => $codes->codes, 'user' => $this->presenter->current($request)]);
    }

    public function sendEmail(TwoFactorRequest $request, TwoFactorService $twoFactor): JsonResponse
    {
        return response()->json($twoFactor->sendEmailCode($this->owner($request), OtpPurpose::TwoStep)->toArray());
    }

    public function enableEmail(EnableEmailRequest $request): JsonResponse
    {
        $codes = $this->settings->enableEmail($this->owner($request), (string) $request->input('code'), (string) $request->input('password'));

        return response()->json(['backupCodes' => $codes?->codes, 'user' => $this->presenter->current($request)]);
    }

    public function disable(ConfirmTwoFactorRequest $request): JsonResponse
    {
        $this->settings->disable($this->owner($request), (string) SpaSession::role(), (string) $request->input('password'), (string) $request->input('code'));

        return response()->json(['ok' => true, 'user' => $this->presenter->current($request)]);
    }

    public function backupCodes(ConfirmTwoFactorRequest $request): JsonResponse
    {
        $codes = $this->settings->regenerateBackupCodes($this->owner($request), (string) $request->input('password'), (string) $request->input('code'));

        return response()->json(['backupCodes' => $codes->codes]);
    }

    /** The signed-in owner, read fresh, with a cap on settings changes (20 per 15 minutes). */
    private function owner(Request $request): User
    {
        $user = $this->fresh(SpaSession::user());
        $this->limiter->hit("2fa-settings:{$user->id}", 20, 900, 'Too many attempts. Please wait and try again.');

        return $user;
    }

    private function fresh(User $user): User
    {
        return User::query()->findOrFail($user->id);
    }
}
