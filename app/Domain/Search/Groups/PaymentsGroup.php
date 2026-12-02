<?php

declare(strict_types=1);

namespace App\Domain\Search\Groups;

use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchHit;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Models\Spa\Search\SearchablePayment;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Payments (invoices) by customer, design, appointment code, method or #invoice. */
final class PaymentsGroup extends ScopedRecordGroup
{
    public function type(): SearchScope
    {
        return SearchScope::Payments;
    }

    public function visible(SearchContext $ctx): bool
    {
        return $ctx->isPanel() && ! $ctx->noClientPages();
    }

    protected function label(SearchContext $ctx): string
    {
        return 'Payments';
    }

    protected function indexModel(): string
    {
        return SearchablePayment::class;
    }

    protected function databaseIds(SearchTerm $term, SearchContext $ctx, int $take): array
    {
        $customerIds = $this->matchingCustomerIds($term, $ctx);
        $q = $this->base()->where(function (Builder $w) use ($term, $customerIds): void {
            $w->where('p.customers_name', 'like', $term->like())->orWhere('p.design', 'like', $term->like())
                ->orWhere('a.appointment_identifier', 'like', $term->like())->orWhere('p.payment_method', 'like', $term->like());
            if ($customerIds !== []) {
                $w->orWhereIn('p.customer_id', $customerIds);
            }
            if ($term->id !== null) {
                $w->orWhere('p.id', $term->id);
            }
        });

        return $this->scoped($q, 'p.artist_id', $ctx)->orderByDesc('p.date')->orderByDesc('p.id')->limit($take)
            ->pluck('p.id')->map(fn ($id): int => (int) $id)->all();
    }

    protected function present(array $ids, SearchTerm $term, SearchContext $ctx): array
    {
        return $this->scoped($this->base(), 'p.artist_id', $ctx)->whereIn('p.id', $ids)
            ->get(['p.id', 'p.customers_name', 'p.design', 'p.total_due', 'p.price', 'p.date', 'a.appointment_identifier'])
            ->map(function (object $x) use ($term, $ctx): SearchHit {
                $code = mb_strtolower((string) $x->appointment_identifier);
                $exactCode = $code !== '' && $code === $term->lower();

                return new SearchHit(
                    id: (int) $x->id,
                    title: ($x->customers_name ?: 'Customer').($x->design ? " · {$x->design}" : ''),
                    href: "{$ctx->panel()}/payments/{$x->id}",
                    subtitle: $this->join(["Invoice #{$x->id}", $this->day($x->date)]),
                    meta: $this->money($x->price ?? $x->total_due),
                    matched: $term->isId($x->id) ? 'Invoice #' : ($code !== '' && str_contains($code, $term->lower()) ? 'Appointment ID' : null),
                    rank: $term->isId($x->id) || $exactCode ? 100 : 0,
                );
            })->all();
    }

    private function base(): Builder
    {
        return DB::table('payments as p')->leftJoin('appointments as a', 'a.id', '=', 'p.appointment_id');
    }
}
