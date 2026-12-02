<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Customer;

use App\Domain\Customer\Services\CustomerProfile;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Customer\AvatarRequest;
use App\Http\Requests\Spa\Customer\CustomerRequest;
use App\Http\Requests\Spa\Customer\UpdateProfileRequest;
use Illuminate\Http\JsonResponse;

/** My profile (reference `customer/profile`). */
final class ProfileController extends SpaController
{
    public function __construct(private readonly CustomerProfile $profile) {}

    public function show(CustomerRequest $request): JsonResponse
    {
        return response()->json($this->profile->present($request->customer()));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->profile->update($request->customer(), $request->validated());

        return response()->json(['profile' => $this->profile->present($user), 'message' => 'Profile updated.']);
    }

    public function avatar(AvatarRequest $request): JsonResponse
    {
        $url = $this->profile->setAvatar($request->customer(), $request->file('avatar'));

        return response()->json(['avatarUrl' => $url, 'message' => 'Profile photo updated.']);
    }

    public function removeAvatar(CustomerRequest $request): JsonResponse
    {
        $this->profile->removeAvatar($request->customer());

        return response()->json(['avatarUrl' => null, 'message' => 'Profile photo removed.']);
    }
}
