<?php

declare(strict_types=1);

namespace App\Domain\Search\Queries;

use App\Domain\Search\DTOs\SearchTerm;
use Illuminate\Database\Query\Builder;

/** Database match on a users row: name, email, username, phone digits (formatting ignored) or id. */
final class UserMatch
{
    public function apply(Builder $query, SearchTerm $term, string $table = 'users'): Builder
    {
        return $query->where(function (Builder $w) use ($term, $table): void {
            $w->where("{$table}.name", 'like', $term->like())
                ->orWhere("{$table}.email", 'like', $term->like())
                ->orWhere("{$table}.username", 'like', $term->like());
            if ($term->digits !== null) {
                $w->orWhereRaw("REGEXP_REPLACE(COALESCE({$table}.phone, ''), '[^0-9]', '') LIKE ?", ['%'.$term->digits.'%']);
            }
            if ($term->id !== null) {
                $w->orWhere("{$table}.id", $term->id);
            }
        });
    }
}
