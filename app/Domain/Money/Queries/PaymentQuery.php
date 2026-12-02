<?php

declare(strict_types=1);

namespace App\Domain\Money\Queries;

use App\Domain\Money\DTOs\PaymentFilters;
use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Support\MoneyContext;
use App\Models\PaymentModel;
use Illuminate\Database\Eloquent\Builder;

/** Payments in the caller's scope, narrowed by the ledger filters. */
final class PaymentQuery
{
    public const SORTS = [
        'date' => 'date',
        'id' => 'id',
        'price' => 'price',
        'paid' => 'deposit_total',
        'due' => 'total_due',
        'tips' => 'tips',
        'customer' => 'customers_name',
        'design' => 'design',
    ];

    public function __construct(private readonly MoneyContext $ctx) {}

    /** @return Builder<PaymentModel> */
    public function build(PaymentFilters $f): Builder
    {
        $q = PaymentModel::query();
        $this->ctx->scope($q, 'artist_id', $f->artistId);
        $search = $f->q;
        $asId = $search !== null && preg_match('/^#?\d+$/', $search) ? (int) ltrim($search, '#') : null;

        return $q
            ->when($f->status === 'active', fn (Builder $b) => $b->where('isarchive', 0))
            ->when($f->status === 'archived', fn (Builder $b) => $b->where('isarchive', 1))
            ->when($f->from, fn (Builder $b, string $d) => $b->whereDate('date', '>=', $d))
            ->when($f->to, fn (Builder $b, string $d) => $b->whereDate('date', '<=', $d))
            ->when($f->customerId, fn (Builder $b, int $c) => $b->where('customer_id', $c))
            ->when($f->method, fn (Builder $b, string $m) => $b->whereRaw("FIND_IN_SET(?, REPLACE(LOWER(payment_method), ' ', '')) > 0", [PaymentMethod::key($m)]))
            ->when($f->balance === 'due', fn (Builder $b) => $b->where('total_due', '>', 0))
            ->when($f->balance === 'paid', fn (Builder $b) => $b->where(fn (Builder $w) => $w->where('total_due', '<=', 0)->orWhereNull('total_due')))
            ->when($search !== null, fn (Builder $b) => $b->where(function (Builder $w) use ($search, $asId): void {
                $w->where('customers_name', 'like', "%{$search}%")->orWhere('design', 'like', "%{$search}%");
                if ($asId) {
                    $w->orWhere('id', $asId);
                }
            }));
    }

    /** @return Builder<PaymentModel> */
    public function sorted(PaymentFilters $f, string $sort = '-date'): Builder
    {
        $desc = str_starts_with($sort, '-');
        $col = self::SORTS[ltrim($sort, '-')] ?? 'date';
        $dir = $desc ? 'desc' : 'asc';

        return $this->build($f)->orderBy($col, $dir)->orderBy('id', $dir);
    }
}
