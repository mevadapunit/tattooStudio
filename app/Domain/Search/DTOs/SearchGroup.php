<?php

declare(strict_types=1);

namespace App\Domain\Search\DTOs;

use App\Domain\Search\Enums\SearchScope;

final readonly class SearchGroup
{
    /** @param list<SearchHit> $items */
    public function __construct(
        public SearchScope $type,
        public string $label,
        public array $items,
    ) {}
}
