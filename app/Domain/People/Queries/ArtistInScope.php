<?php

declare(strict_types=1);

namespace App\Domain\People\Queries;

use App\Domain\Spa\Enums\PanelRole;
use App\Domain\Spa\Queries\ArtistScope;
use App\Models\User;
use App\Spa\SpaSession;

/** An artist the signed-in admin / sales rep may manage, or null (the controller answers 404). */
final class ArtistInScope
{
    public function __construct(private readonly ArtistScope $scope) {}

    public function find(int|string $id): ?User
    {
        $id = (int) (is_numeric($id) ? $id : 0);
        if ($id <= 0 || ! $this->scope->allows(SpaSession::user(), PanelRole::tryFrom((string) SpaSession::role()), $id)) {
            return null;
        }

        return User::query()->with(['artistData', 'timeData', 'createdBy'])->where('type', 'artist')->find($id);
    }
}
