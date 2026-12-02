<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People;

use App\Http\Middleware\SpaAuthenticate;
use App\Models\User;
use App\Policies\ArtistFormPolicy;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Requests that act on one artist's profile: `/artists/{id}/…` (admin / sales, scoped, 404 outside
 * scope) or `/artist-account/profile/…` (the signed-in artist).
 */
trait TargetsArtist
{
    use ResolvesArtist {
        artist as private scopedArtist;
    }

    public function authorize(): bool
    {
        $user = SpaSession::user();
        if ($user === null) {
            return false;
        }
        $policy = app(ArtistFormPolicy::class);
        $response = $this->route('id') !== null ? $policy->update($user, $this->scopedArtist()) : $policy->editOwn($user);
        $this->deny($response);

        return true;
    }

    public function artist(): User
    {
        if ($this->route('id') !== null) {
            return $this->scopedArtist();
        }
        $user = SpaSession::user();
        $user?->loadMissing(['artistData', 'timeData', 'createdBy']);

        return $user ?? throw new HttpResponseException(SpaAuthenticate::error(401, 'UNAUTHENTICATED', 'Please sign in.'));
    }

    private function deny(Response $response): void
    {
        if ($response->denied()) {
            $status = $response->status() ?? 403;
            throw new HttpResponseException(SpaAuthenticate::error($status, $status === 404 ? 'NOT_FOUND' : 'FORBIDDEN', (string) ($response->message() ?: "You can't do that.")));
        }
    }
}
