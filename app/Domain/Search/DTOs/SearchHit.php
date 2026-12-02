<?php

declare(strict_types=1);

namespace App\Domain\Search\DTOs;

/** One suggestion: where it goes, what it shows and why it matched. */
final readonly class SearchHit
{
    public function __construct(
        public int|string $id,
        public string $title,
        public string $href,
        public ?string $subtitle = null,
        public ?string $status = null,
        public ?string $meta = null,
        public ?string $matched = null,
        public int $rank = 0,
        public bool $hasAvatar = false,
        public ?string $avatarUrl = null,
    ) {}
}
