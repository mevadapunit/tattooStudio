<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\DTOs\ExpenseFilters;
use App\Domain\Money\Enums\ExpenseCategory;
use App\Domain\Money\Queries\ExpenseQuery;
use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Money;
use App\Domain\Money\Support\MoneyContext;
use App\Models\ExpenseItem;
use App\Models\ExpenseModel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Expense rows, KPIs, the item picker and the printable report. */
final class ExpenseLedger
{
    public function __construct(
        private readonly ExpenseQuery $query,
        private readonly MoneyContext $ctx,
    ) {}

    /** @param Collection<int, ExpenseModel> $rows @return list<array<string, mixed>> */
    public function rows(Collection $rows): array
    {
        $names = User::query()->whereIn('id', $rows->pluck('user_id')->unique())->pluck('name', 'id');

        return $rows->map(function (ExpenseModel $r) use ($names): array {
            $cat = ExpenseCategory::fromLabel($r->expense_type);

            return [
                'id' => (int) $r->id,
                'date' => DepositLog::day($r->transaction_date) ?: null,
                'artist' => ['id' => (int) $r->user_id, 'name' => $names[$r->user_id] ?? 'Artist'],
                'category' => $cat?->value,
                'categoryLabel' => $cat?->label() ?? ($r->expense_type ?: 'Uncategorised'),
                'itemId' => $r->expense_item_id ? (int) $r->expense_item_id : null,
                'item' => $r->expense_items ?: '—',
                'paymentMethod' => $r->payment_method,
                'amount' => Money::num($r->amount),
                'note' => $r->note,
                'isArchived' => (int) $r->isarchive === 1,
                'auto' => str_starts_with((string) $r->note, 'Subscription for'),
            ];
        })->values()->all();
    }

    /** @return array<string, mixed> */
    public function summary(ExpenseFilters $f): array
    {
        $rows = $this->rows($this->query->build($f)->get());
        $byCat = [];
        $monthly = [];
        foreach ($rows as $r) {
            $g = $byCat[$r['categoryLabel']] ?? ['category' => $r['category'], 'label' => $r['categoryLabel'], 'total' => 0.0, 'count' => 0];
            $g['total'] += $r['amount'];
            $g['count']++;
            $byCat[$r['categoryLabel']] = $g;
            if ($r['date']) {
                $m = substr($r['date'], 0, 7);
                $monthly[$m] = ($monthly[$m] ?? 0) + $r['amount'];
            }
        }
        $previous = null;
        if ($f->from && $f->to) {
            $from = CarbonImmutable::parse($f->from);
            $days = $from->diffInDays(CarbonImmutable::parse($f->to)) + 1;
            $previous = ['total' => Money::round((float) $this->query->build($f->with(['from' => $from->subDays($days)->toDateString(), 'to' => $from->subDay()->toDateString()]))->sum('amount'))];
        }
        $all = $f->with(['status' => 'all']);
        $active = $this->query->build($all)->where('isarchive', 0)->count();
        $archived = $this->query->build($all)->where('isarchive', 1)->count();
        $total = Money::round(array_sum(array_column($rows, 'amount')));
        $cats = array_values(array_map(fn (array $g): array => ['total' => Money::round($g['total'])] + $g, $byCat));
        usort($cats, fn (array $a, array $b): int => $b['total'] <=> $a['total']);
        ksort($monthly);

        return [
            'total' => $total,
            'count' => count($rows),
            'average' => $rows ? Money::round($total / count($rows)) : 0,
            'byCategory' => $cats,
            'monthly' => array_map(fn ($k, $v): array => ['bucket' => (string) $k, 'total' => Money::round($v)], array_keys($monthly), $monthly),
            'previous' => $previous,
            'counts' => ['active' => $active, 'archived' => $archived, 'all' => $active + $archived],
        ];
    }

    /** @return list<array<string, mixed>> item picker grouped by category */
    public function items(): array
    {
        $items = ExpenseItem::query()->orderBy('description')->get(['id', 'description', 'expense_type']);
        $out = [];
        foreach (ExpenseCategory::cases() as $c) {
            $group = $items->filter(fn ($i) => ExpenseCategory::fromLabel($i->expense_type) === $c)->map(fn ($i): array => ['id' => (int) $i->id, 'description' => $i->description])->values()->all();
            if ($group !== []) {
                $out[] = ['category' => $c->value, 'label' => $c->label(), 'items' => $group];
            }
        }

        return $out;
    }

    /** @return array<string, mixed> */
    public function report(ExpenseFilters $f): array
    {
        $rows = $this->rows($this->query->build($f)->orderBy('expense_type')->orderBy('transaction_date')->limit(5000)->get());
        $groups = [];
        foreach ($rows as $r) {
            $groups[$r['categoryLabel']][] = $r;
        }
        ksort($groups);
        $ids = $this->ctx->artistIds($f->artistId);
        $artist = $ids !== null && $ids->count() === 1 ? User::query()->find($ids->first(), ['id', 'name', 'email']) : null;

        return [
            'artist' => $artist ? ['id' => (int) $artist->id, 'name' => $artist->name, 'email' => $artist->email] : null,
            'range' => ['from' => $f->from, 'to' => $f->to],
            'groups' => array_map(fn (string $label, array $items): array => ['label' => $label, 'items' => $items, 'subtotal' => Money::round(array_sum(array_column($items, 'amount')))], array_keys($groups), array_values($groups)),
            'total' => Money::round(array_sum(array_column($rows, 'amount'))),
            'count' => count($rows),
            'generatedAt' => now()->toIso8601String(),
        ];
    }
}
