<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchHit;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Domain\Spa\Enums\PanelRole;
use App\Models\Spa\Search\SearchableAppointment;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** A customer's own appointments by design, code, artist or #id. */
final class MyAppointmentsGroup extends IndexedGroup
{
    public function type(): SearchScope
    {
        return SearchScope::Appointments;
    }

    public function visible(SearchContext $ctx): bool
    {
        return $ctx->role === PanelRole::Customer;
    }

    protected function label(SearchContext $ctx): string
    {
        return 'My appointments';
    }

    protected function indexModel(): string
    {
        return SearchableAppointment::class;
    }

    protected function indexFilter(SearchContext $ctx): string
    {
        return "customer_id = {$ctx->userId}";
    }

    protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        return $this->base($ctx)->where(function (Builder $w) use ($term): void {
            $w->where('a.design_name', 'like', $term->like())->orWhere('a.appointment_identifier', 'like', $term->like())->orWhere('ar.name', 'like', $term->like());
            if ($term->id !== null) {
                $w->orWhere('a.id', $term->id);
            }
        })->orderByDesc('a.start_datetime')->limit($take)->pluck('a.id')->map(fn ($id): int => (int) $id)->all();
    }

    protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array
    {
        return $this->base($ctx)->whereIn('a.id', $ids)
            ->get(['a.id', 'a.appointment_identifier', 'a.design_name', 'a.start_datetime', 'a.appointment_status', 'ar.name as artist'])
            ->map(fn (object $a): SearchHit => new SearchHit(
                id: (int) $a->id,
                title: $a->design_name ?: 'Tattoo session',
                href: '/account/appointments/'.rawurlencode((string) $a->appointment_identifier),
                subtitle: $this->join([$a->artist, $this->stamp($a->start_datetime)]),
                status: $a->appointment_status,
                meta: $a->appointment_identifier,
            ))->all();
    }

    private function base(SearchContext $ctx): Builder
    {
        return DB::table('appointments as a')->leftJoin('users as ar', 'ar.id', '=', 'a.artist_id')->where('a.user_id', $ctx->userId);
    }
}
