<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\ArtistAccount;

use App\Domain\People\Services\ArtistProfileWriter;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\People\ShowArtistFormRequest;
use App\Http\Requests\Spa\People\UpdateOwnProfileRequest;
use App\Http\Resources\Spa\People\ArtistFormResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * Artist › Shop profile (/studio/profile): the artist edits their own profile with the shared artist
 * form. Name, username and email are read-only. Files, Studio Admin password, options and date
 * reading use the shared ArtistFormController endpoints under /artist-account/profile.
 */
final class ProfileController extends SpaController
{
    public function show(ShowArtistFormRequest $request): ArtistFormResource
    {
        return new ArtistFormResource($request->artist());
    }

    public function update(UpdateOwnProfileRequest $request, ArtistProfileWriter $writer): JsonResponse
    {
        /** @var User $artist */
        $artist = $this->user();
        $writer->save($artist, $request->data());

        return $this->ok(['message' => 'Profile updated successfully.']);
    }
}
