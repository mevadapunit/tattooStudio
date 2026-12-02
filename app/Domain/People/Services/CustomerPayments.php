<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\Customer\Support\ShopTime;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Admin › Customer detail › Payment history (every artist's payments for this customer). */
final class CustomerPayments
{
    public const SORT = [
        'date' => 'x.date',
        'design' => 'x.design',
        'price' => 'x.price',
        'paid' => 'x.deposit_total',
        'due' => 'x.total_due',
        'id' => 'x.id',
    ];

    private const METHOD_LABELS = [
        'cc' => 'CC', 'cashapp' => 'CashApp', 'venomo' => 'Venmo', 'venmo' => 'Venmo', 'paypal' => 'PayPal',
        'applepay' => 'Apple Pay', 'googlepay' => 'Google Pay', 'zelle' => 'Zelle', 'cash' => 'Cash', 'check' => 'Check',
    ];

    public function query(User $customer): Builder
    {
        return DB::table('payments as x')->leftJoin('users as a', 'a.id', '=', 'x.artist_id')
            ->where('x.customer_id', $customer->id)
            ->select('x.id', 'x.date', 'x.design', 'x.placement', 'x.price', 'x.deposit_total', 'x.total_due', 'x.tips', 'x.payment_method', 'x.deposit_log', 'x.artist_id', 'a.name as artist_name');
    }

    /** @return array<string, mixed> */
    public function row(object $p): array
    {
        return [
            'id' => (int) $p->id,
            'date' => ShopTime::day($p->date),
            'design' => $p->design ?: null,
            'placement' => $p->placement ?: null,
            'artist' => $p->artist_id ? ['id' => (int) $p->artist_id, 'name' => (string) $p->artist_name] : null,
            'price' => (float) $p->price,
            'paid' => (float) $p->deposit_total,
            'due' => (float) $p->total_due,
            'tips' => (float) $p->tips,
            'methods' => $this->methods($p->deposit_log, $p->payment_method),
        ];
    }

    /** @return array{count: int, price: float, collected: float, tips: float, due: float} */
    public function totals(User $customer): array
    {
        $t = DB::table('payments')->where('customer_id', $customer->id)
            ->selectRaw('COUNT(*) AS c, COALESCE(SUM(price), 0) AS price, COALESCE(SUM(deposit_total), 0) AS paid, COALESCE(SUM(tips), 0) AS tips, COALESCE(SUM(total_due), 0) AS due')
            ->first();

        return ['count' => (int) $t->c, 'price' => round((float) $t->price, 2), 'collected' => round((float) $t->paid, 2), 'tips' => round((float) $t->tips, 2), 'due' => round((float) $t->due, 2)];
    }

    /** @return list<string> */
    public function methods(?string $depositLog, ?string $paymentMethod): array
    {
        $log = json_decode((string) $depositLog, true);
        $keys = is_array($log) ? array_values(array_filter(array_map(static fn ($l) => is_array($l) ? ($l['method'] ?? null) : null, $log))) : [];
        if ($keys === []) {
            $keys = array_values(array_filter(array_map('trim', explode(',', (string) $paymentMethod))));
        }

        return array_values(array_unique(array_map(static fn ($m): string => self::METHOD_LABELS[strtolower((string) $m)] ?? ucfirst((string) $m), $keys)));
    }
}
