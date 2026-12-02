<?php

declare(strict_types=1);

namespace App\Domain\People\Queries;

use App\Domain\People\Enums\ArtistStatus;
use App\Domain\Spa\Enums\PanelRole;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Database\Eloquent\Builder;

/**
 * Artists the signed-in staff member may manage: admins see every artist, sales only the
 * artists they created (users.created_by). Anything outside that scope is "not found".
 */
final class ArtistDirectory
{
    /** @return Builder<User> */
    public function visible(): Builder
    {
        $query = User::query()->where('users.type', 'artist');
        $user = SpaSession::user();

        return match (PanelRole::tryFrom((string) SpaSession::role())) {
            PanelRole::Admin => $query,
            PanelRole::Sales => $query->where('users.created_by', $user?->id ?? 0),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /** @return Builder<User> */
    public function search(?string $q, ArtistStatus $status): Builder
    {
        $query = $this->visible();
        $q = trim((string) $q);
        if ($q !== '') {
            $digits = preg_replace('/\D/', '', $q) ?? '';
            $query->where(fn (Builder $w) => $w->where('users.name', 'like', "%{$q}%")
                ->orWhere('users.email', 'like', "%{$q}%")
                ->orWhere('users.username', 'like', "%{$q}%")
                ->when(strlen($digits) >= 3, fn (Builder $p) => $p->orWhere('users.phone', 'like', "%{$digits}%")));
        }

        return $status->apply($query);
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $out = [];
        foreach (ArtistStatus::cases() as $status) {
            $out[$status->value] = $status->apply($this->visible())->count();
        }

        return $out;
    }

    public function find(int $id): ?User
    {
        return $this->visible()->whereKey($id)->first();
    }
}
