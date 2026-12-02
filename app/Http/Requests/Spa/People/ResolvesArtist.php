<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People;

use App\Domain\People\Queries\ArtistInScope;
use App\Http\Middleware\SpaAuthenticate;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;

/** The {id} artist of an admin / sales request, limited to the user's scope (404 otherwise). */
trait ResolvesArtist
{
    private ?User $resolvedArtist = null;

    public function artist(): User
    {
        return $this->resolvedArtist ??= app(ArtistInScope::class)->find((string) $this->route('id'))
            ?? throw new HttpResponseException(SpaAuthenticate::error(404, 'NOT_FOUND', 'This artist was not found.'));
    }
}
