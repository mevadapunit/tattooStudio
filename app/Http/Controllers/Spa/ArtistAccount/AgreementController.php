<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\ArtistAccount;

use App\Domain\People\Actions\SignArtistAgreement;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\People\Account\SignAgreementRequest;
use App\Http\Resources\Spa\People\Account\AgreementResource;
use App\Models\ArtistAgreement;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Artist › License agreement (/studio/agreement). Routes use ArtistSessionOnly, not spa.auth, so an
 * artist who hasn't signed yet can reach them.
 */
final class AgreementController extends SpaController
{
    public function show(): AgreementResource
    {
        $artist = $this->artist();
        Gate::forUser($artist)->authorize('view', ArtistAgreement::class);

        return new AgreementResource($artist, ArtistAgreement::where('artist_id', $artist->id)->latest('id')->first());
    }

    public function store(SignAgreementRequest $request, SignArtistAgreement $sign): JsonResponse
    {
        $sign->handle($this->artist(), $request->signature());

        return $this->ok(['message' => 'Agreement signed successfully. Welcome aboard!']);
    }

    private function artist(): User
    {
        $artist = Auth::guard('artists')->user();

        return $artist instanceof User ? $artist : $this->fail(401, 'UNAUTHENTICATED', 'Please sign in to continue.');
    }
}
