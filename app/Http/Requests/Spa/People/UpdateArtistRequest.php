<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People;

use App\Domain\People\DTOs\ArtistProfileData;
use App\Spa\SpaSession;

/** PUT /spa-api/artists/{id}: admin / sales edit (artistUpdateSchema). Outside the user's scope → 404. */
final class UpdateArtistRequest extends ArtistProfileRequest
{
    use ResolvesArtist;

    public function authorize(): bool
    {
        $user = SpaSession::user();

        return $user !== null && $this->decide($this->policy()->update($user, $this->artist()));
    }

    public function data(): ArtistProfileData
    {
        return ArtistProfileData::fromValidated($this->validated());
    }
}
