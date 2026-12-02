<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People;

use App\Domain\People\DTOs\ArtistProfileData;
use App\Spa\SpaSession;

/** PUT /spa-api/artist-account/profile: the artist's own Shop profile (artistUpdateSchema). */
final class UpdateOwnProfileRequest extends ArtistProfileRequest
{
    public function authorize(): bool
    {
        $user = SpaSession::user();

        return $user !== null && $this->decide($this->policy()->editOwn($user));
    }

    public function data(): ArtistProfileData
    {
        return ArtistProfileData::fromValidated($this->validated());
    }
}
