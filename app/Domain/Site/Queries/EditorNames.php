<?php

declare(strict_types=1);

namespace App\Domain\Site\Queries;

use App\Models\User;

/** Names of the admins who saved pages / revisions (one query for a list). */
final class EditorNames
{
    /**
     * @param  iterable<int|null>  $ids
     * @return array<int, string>
     */
    public function for(iterable $ids): array
    {
        $list = array_values(array_unique(array_filter([...$ids])));

        return $list ? User::query()->whereIn('id', $list)->pluck('name', 'id')->map(fn (?string $n): string => $n ?: 'Admin')->all() : [];
    }
}
