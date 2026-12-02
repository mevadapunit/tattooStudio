<?php

declare(strict_types=1);

namespace App\Domain\Search\Services;

use App\Domain\Search\DTOs\SearchHit;
use App\Domain\Search\DTOs\SearchTerm;

/** Hits for people (artists, sales, customers) with the "which field matched" hint. */
final class UserHits
{
    public function hit(object $u, string $href, SearchTerm $term, ?string $meta = null): SearchHit
    {
        [$matched, $rank] = $this->matched($u, $term);

        return new SearchHit(
            id: (int) $u->id,
            title: (string) $u->name,
            href: $href,
            subtitle: implode(' · ', array_filter([$u->email, $u->phone])) ?: null,
            status: (int) ($u->account_hold ?? 0) === 1 ? 'HOLD' : ((string) ($u->status ?? '1') === '0' ? 'BLOCKED' : null),
            meta: $meta,
            matched: $matched,
            rank: $rank,
            hasAvatar: true,
            avatarUrl: $this->avatar($u->profile_image ?? null),
        );
    }

    /** @return array{0: string|null, 1: int} */
    private function matched(object $u, SearchTerm $term): array
    {
        $t = $term->lower();
        $name = mb_strtolower((string) $u->name);

        return match (true) {
            $term->isId($u->id) => ['ID', 100],
            str_starts_with($name, $t) => [null, 50],
            str_contains($name, $t) => [null, 40],
            str_contains(mb_strtolower((string) $u->email), $t) => ['Email', 30],
            str_contains(mb_strtolower((string) ($u->username ?? '')), $t) => ['Username', 25],
            $term->digits !== null && str_contains((string) preg_replace('/\D/', '', (string) $u->phone), $term->digits) => ['Phone', 20],
            default => [null, 0],
        };
    }

    private function avatar(?string $file): ?string
    {
        return $file && is_file(public_path('storage/ProfileImage/'.$file)) ? asset('storage/ProfileImage/'.$file) : null;
    }
}
