<?php

declare(strict_types=1);

namespace App\Domain\Site\DTOs;

/** Result of saving a page: its address now and before (a change leaves a redirect), and the new lock token. */
final readonly class SavedPage
{
    public function __construct(public int $id, public string $path, public string $oldPath, public string $updatedAt) {}

    public function moved(): bool
    {
        return $this->path !== $this->oldPath;
    }

    /** @return array{id: int, path: string, oldPath: string, updatedAt: string} */
    public function toArray(): array
    {
        return ['id' => $this->id, 'path' => $this->path, 'oldPath' => $this->oldPath, 'updatedAt' => $this->updatedAt];
    }
}
