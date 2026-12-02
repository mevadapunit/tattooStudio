<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\Customer\Support\ShopTime;
use App\Domain\People\Support\StoredFile;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Studio › Client profile: details, private note, and the viewer's quotes / appointments /
 * payments / consent forms / artworks with this customer (limited to `$artistIds`; null = all).
 */
final class ClientProfile
{
    private const CLOSED_STATUSES = ['CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED'];

    public const ARTWORKS_PER_PAGE = 8;

    public function __construct(private readonly CustomerJourney $journey, private readonly CustomerPayments $payments) {}

    /**
     * @param  Collection<int, int>|null  $artistIds
     * @return array<string, mixed>
     */
    public function for(User $u, ?Collection $artistIds): array
    {
        $quotes = $this->scoped(DB::table('quotes as x'), $artistIds)->where('x.user_id', $u->id)
            ->orderByDesc('x.created_at')->limit(50)
            ->get(['x.id', 'x.design_name', 'x.status', 'x.quote_type', 'x.provide_price', 'x.discounted_price', 'x.created_at', 'x.isarchive', 'x.link_send_status', 'a.id as artist_id', 'a.name as artist_name']);
        $appointments = $this->scoped(DB::table('appointments as x'), $artistIds)->where('x.user_id', $u->id)
            ->orderByRaw('x.start_datetime IS NULL, x.start_datetime DESC')->limit(50)
            ->get(['x.id', 'x.appointment_identifier', 'x.design_name', 'x.start_datetime', 'x.total_quote', 'x.appointment_status', 'x.created_at', 'a.id as artist_id', 'a.name as artist_name']);
        $payments = $this->scoped(DB::table('payments as x'), $artistIds)->leftJoin('appointments as ap', 'ap.id', '=', 'x.appointment_id')->where('x.customer_id', $u->id)
            ->orderByDesc('x.date')->limit(100)
            ->get(['x.id', 'x.date', 'x.design', 'x.price', 'x.deposit_total', 'x.total_due', 'x.tips', 'x.fees', 'x.payment_method', 'x.deposit_log', 'x.shop_percentage', 'x.artist_percentage', 'x.appointment_id', 'ap.appointment_identifier']);
        $forms = $this->scoped(DB::table('tatto_form as x'), $artistIds)->leftJoin('quotes as q', 'q.id', '=', 'x.quote_id')->where('x.user_id', $u->id)
            ->orderByDesc('x.id')
            ->get(['x.id', 'x.todaysdate', 'x.quote_id', 'q.quote_type']);
        $formAppointments = DB::table('appointments')->whereIn('quote_id', $forms->pluck('quote_id')->filter()->all() ?: [0])
            ->orderBy('id')->get(['id', 'quote_id', 'appointment_identifier'])->unique('quote_id')->keyBy('quote_id');
        $firstConversion = $this->scoped(DB::table('customer_conversions as x'), $artistIds)->where('x.user_id', $u->id)->min('x.created_at');

        $paymentRows = $payments->map(fn ($p): array => $this->payment($p))->values();
        $sum = fn (string $k): float => round((float) $paymentRows->sum($k), 2);
        [$first, $last] = array_pad(preg_split('/\s+/', trim((string) $u->name), 2) ?: [], 2, '');
        $now = ShopTime::now();

        return [
            'customer' => [
                'id' => (int) $u->id,
                'name' => (string) $u->name,
                'firstName' => $first,
                'lastName' => $last,
                'email' => (string) $u->email,
                'phone' => $u->phone ?: null,
                'avatarUrl' => SpaSession::avatarUrl($u),
                'address' => $u->address ?: null,
                'address2' => $u->address2 ?: null,
                'city' => $u->city ?: null,
                'state' => $u->state ?: null,
                'zipcode' => $u->zipcode ?: null,
                'country' => $u->country ?: null,
                'dob' => ShopTime::day($u->dob),
                'sex' => $u->sex ? strtoupper((string) $u->sex) : null,
                'isWalkIn' => CustomerJourney::isWalkIn($u),
                'convertedDate' => ShopTime::day($u->coverted_date) ?? ShopTime::day($firstConversion),
                'createdAt' => ShopTime::stamp($u->created_at),
                'note' => $u->note ?: null,
            ],
            'stats' => [
                'appointments' => $appointments->count(),
                'upcoming' => $appointments->filter(fn ($a): bool => $a->start_datetime && ShopTime::parse($a->start_datetime)?->greaterThan($now) && ! in_array($a->appointment_status, self::CLOSED_STATUSES, true))->count(),
                'totalSpent' => $sum('paid'),
                'balanceDue' => $sum('due'),
                'forms' => $forms->count(),
                'artworks' => $this->artworks($u, $artistIds)->count(),
            ],
            'quotes' => $quotes->map(fn ($q): array => [
                'id' => (int) $q->id,
                'designName' => $q->design_name ?: null,
                'status' => $q->status ?: 'Requested',
                'isWalkIn' => (int) $q->quote_type === 1,
                'price' => $this->money($q->discounted_price) ?? $this->money($q->provide_price),
                'createdAt' => ShopTime::stamp($q->created_at),
                'isArchived' => (int) $q->isarchive === 1,
                'consentState' => match ((int) $q->link_send_status) {
                    2 => 'submitted',
                    1 => 'sent',
                    default => 'not_sent',
                },
                'artist' => ['id' => (int) $q->artist_id, 'name' => (string) $q->artist_name],
            ])->values()->all(),
            'appointments' => $appointments->map(fn ($a): array => [
                'id' => (int) $a->id,
                'identifier' => (string) $a->appointment_identifier,
                'designName' => $a->design_name ?: null,
                'localStart' => $a->start_datetime ? ShopTime::parse($a->start_datetime)?->format('Y-m-d\TH:i') : null,
                'totalQuote' => (float) $a->total_quote,
                'status' => $a->appointment_status ?: null,
                'createdAt' => ShopTime::stamp($a->created_at),
                'artist' => $a->artist_id ? ['id' => (int) $a->artist_id, 'name' => (string) $a->artist_name] : null,
            ])->values()->all(),
            'payments' => [
                'rows' => $paymentRows->all(),
                'totals' => ['price' => $sum('price'), 'paid' => $sum('paid'), 'due' => $sum('due'), 'tips' => $sum('tips'), 'fees' => $sum('fees'), 'shop' => $sum('shop'), 'artist' => $sum('artist')],
            ],
            'forms' => $forms->map(function ($f) use ($formAppointments): array {
                $appt = $f->quote_id ? ($formAppointments[$f->quote_id] ?? null) : null;

                return [
                    'id' => (int) $f->id,
                    'date' => ShopTime::day($f->todaysdate),
                    'appointmentId' => $appt ? (int) $appt->id : null,
                    'appointmentIdentifier' => $appt?->appointment_identifier,
                    'isWalkIn' => (int) $f->quote_type === 1 || $appt === null,
                ];
            })->values()->all(),
            'journey' => $this->journey->for($u, $artistIds),
        ];
    }

    /**
     * @param  Collection<int, int>|null  $artistIds
     * @return array{data: list<array<string, mixed>>, hasMore: bool, total: int}
     */
    public function artworkPage(User $u, ?Collection $artistIds, int $page): array
    {
        $query = $this->artworks($u, $artistIds);
        $total = (clone $query)->count();
        $rows = $query->orderByDesc('created_at')->forPage($page, self::ARTWORKS_PER_PAGE)->get(['id', 'title', 'image', 'created_at']);

        return [
            'data' => $rows->map(fn ($a): array => [
                'id' => (int) $a->id,
                'title' => (string) $a->title,
                'imageUrl' => StoredFile::url('ArtworkImage', $a->image),
                'createdAt' => ShopTime::stamp($a->created_at),
            ])->values()->all(),
            'hasMore' => $page * self::ARTWORKS_PER_PAGE < $total,
            'total' => $total,
        ];
    }

    /** @param Collection<int, int>|null $artistIds */
    private function artworks(User $u, ?Collection $artistIds): Builder
    {
        $query = DB::table('artworks')->where('customer_id', $u->id);

        return $artistIds === null ? $query : $query->whereIn('user_id', $artistIds->all() ?: [0]);
    }

    /** @param Collection<int, int>|null $artistIds */
    private function scoped(Builder $query, ?Collection $artistIds): Builder
    {
        $query->leftJoin('users as a', 'a.id', '=', 'x.artist_id');

        return $artistIds === null ? $query : $query->whereIn('x.artist_id', $artistIds->all() ?: [0]);
    }

    /** @return array<string, mixed> */
    private function payment(object $p): array
    {
        $price = (float) $p->price;
        $methods = $this->payments->methods($p->deposit_log, $p->payment_method);

        return [
            'id' => (int) $p->id,
            'date' => ShopTime::day($p->date),
            'design' => $p->design ?: null,
            'appointmentId' => $p->appointment_id ? (int) $p->appointment_id : null,
            'appointmentIdentifier' => $p->appointment_identifier,
            'price' => $price,
            'paid' => (float) $p->deposit_total,
            'due' => (float) $p->total_due,
            'tips' => (float) $p->tips,
            'fees' => (float) $p->fees,
            'methods' => $methods,
            // Legacy columns: these hold the dollar split, not percentages.
            'shop' => (float) $p->shop_percentage,
            'artist' => (float) $p->artist_percentage,
        ];
    }

    private function money(mixed $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }
}
