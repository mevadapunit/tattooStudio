<?php

declare(strict_types=1);

namespace App\Domain\Search\Contracts;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchGroup;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;

interface SearchGroupProvider
{
    public function type(): SearchScope;

    /** May this user see this group at all? */
    public function visible(SearchContext $ctx): bool;

    public function search(SearchTerm $term, SearchContext $ctx, int $take): ?SearchGroup;
}
