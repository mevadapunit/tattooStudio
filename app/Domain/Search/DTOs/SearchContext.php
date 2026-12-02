<?php

declare(strict_types=1);

namespace App\Domain\Search\DTOs;

use App\Domain\Spa\Enums\PanelRole;

/** Who is searching and what they may see. */
final readonly class SearchContext
{
    /** @param list<int>|null $artistIds null = every artist (admin) */
    public function __construct(
        public PanelRole $role,
        public int $userId,
        public bool $studioAdmin,
        public bool $planLimited,
        public ?array $artistIds,
    ) {}

    public function isPanel(): bool
    {
        return $this->role->isStaff();
    }

    /** Front desk or a Limited Access artist: no customer or payment pages. */
    public function noClientPages(): bool
    {
        return $this->studioAdmin || $this->planLimited;
    }

    /** Results span several artists, so hits name the artist. */
    public function multiArtist(): bool
    {
        return $this->artistIds === null || count($this->artistIds) > 1;
    }

    public function panel(): string
    {
        return $this->role === PanelRole::Admin ? '/admin' : '/studio';
    }
}
