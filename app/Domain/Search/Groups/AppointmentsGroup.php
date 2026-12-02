<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchHit;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Models\Spa\Search\SearchableAppointment;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Appointments by code, design, placement, customer (name, email, phone) or id; artist name when several artists. */
final class AppointmentsGroup extends ScopedRecordGroup
{
    public function type(): SearchScope
    {
        return SearchScope::Appointments;
    }

    public function visible(SearchContext $ctx): bool
    {
        return $ctx->isPanel();
    }

    protected function label(SearchContext $ctx): string
    {
        return 'Appointments';
    }

    protected function indexModel(): string
    {
        return SearchableAppointment::class;
    }

    protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        $customerIds = $this->matchingCustomerIds($term, $ctx);
        $q = $this->base()->where(function (Builder $w) use ($term, $ctx, $customerIds): void {
            $w->where('a.appointment_identifier', 'like', $term->like())->orWhere('a.design_name', 'like', $term->like())
                ->orWhere('q.placement', 'like', $term->like())->orWhere('q.front_back_view', 'like', $term->like());
            if ($customerIds !== []) {
                $w->orWhereIn('a.user_id', $customerIds);
            }
            if ($term->id !== null) {
                $w->orWhere('a.id', $term->id);
            }
            if ($ctx->multiArtist()) {
                $w->orWhere('ar.name', 'like', $term->like());
            }
        });

        return $this->scoped($q, 'a.artist_id', $ctx)->orderByDesc('a.start_datetime')->limit($take)
            ->pluck('a.id')->map(fn ($id): int => (int) $id)->all();
    }

    protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array
    {
        $rows = $this->scoped($this->base(), 'a.artist_id', $ctx)->whereIn('a.id', $ids)
            ->get(['a.id', 'a.appointment_identifier', 'a.design_name', 'a.start_datetime', 'a.appointment_status', 'c.name as customer', 'ar.name as artist']);

        return $rows->map(function (object $a) use ($term, $ctx): SearchHit {
            $code = mb_strtolower((string) $a->appointment_identifier);
            $exact = $term->isId($a->id) || ($code !== '' && $code === $term->lower());

            return new SearchHit(
                id: (int) $a->id,
                title: ($a->customer ?: 'Customer').' · '.($a->design_name ?: 'Tattoo session'),
                href: "{$ctx->panel()}/appointments/{$a->id}",
                subtitle: $this->join([$this->stamp($a->start_datetime) ?? 'Not scheduled', $ctx->multiArtist() ? $a->artist : null]),
                status: $a->appointment_status,
                meta: $a->appointment_identifier,
                matched: $exact || ($code !== '' && str_contains($code, $term->lower())) ? 'Appointment ID' : null,
                rank: $exact ? 100 : 0,
            );
        })->all();
    }

    private function base(): Builder
    {
        return DB::table('appointments as a')
            ->leftJoin('users as c', 'c.id', '=', 'a.user_id')
            ->leftJoin('users as ar', 'ar.id', '=', 'a.artist_id')
            ->leftJoin('quotes as q', 'q.id', '=', 'a.quote_id');
    }
}
