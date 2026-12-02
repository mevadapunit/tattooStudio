<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\DTOs\FeeSettings;
use App\Domain\Money\DTOs\LogEntry;
use App\Domain\Money\Enums\PaymentMethod;
use App\Domain\Money\Enums\PaymentStatus;
use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Mailable;
use App\Models\Appointment;
use App\Models\PaymentModel;
use App\Models\Placement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** Turns payments into the shapes the ledger, detail screen, invoice and reports use. */
final class PaymentPresenter
{
    public function __construct(
        private readonly PaymentMath $math,
        private readonly ArtistSettings $settings,
        private readonly ConsentLookup $consent,
    ) {}

    /**
     * Ledger rows.
     *
     * @param  Collection<int, PaymentModel>  $rows
     * @return list<array<string, mixed>>
     */
    public function rows(Collection $rows): array
    {
        $this->settings->warm($rows->pluck('artist_id'));
        $places = $this->placements($rows->pluck('placement'));
        $appts = Appointment::query()->whereIn('id', $rows->pluck('appointment_id')->filter()->unique())->pluck('appointment_identifier', 'id');
        $consent = $this->consent->forRows($rows);

        return $rows->map(function (PaymentModel $r) use ($places, $appts, $consent): array {
            $s = $this->settings->for($r->artist_id ? (int) $r->artist_id : null);
            $d = $this->math->derive($r, $s?->fees ?? FeeSettings::fallback());

            return [
                'id' => (int) $r->id,
                'date' => DepositLog::day($r->date) ?: null,
                'design' => $r->design,
                'placement' => $this->placementTitle($places, $r->placement),
                'customer' => ['id' => (int) $r->customer_id, 'name' => $r->customers_name ?: 'Customer'],
                'artist' => $r->artist_id ? ['id' => (int) $r->artist_id, 'name' => $s?->name ?? 'Artist'] : null,
                'appointment' => $r->appointment_id ? ['id' => (int) $r->appointment_id, 'identifier' => $appts[$r->appointment_id] ?? null] : null,
                'price' => $d->price,
                'paid' => $d->paid,
                'due' => $d->due,
                'tips' => $d->tips,
                'tipCcFees' => $d->tipCcFees,
                'tipFeePending' => $d->tipFeePending,
                'ccFeesPending' => $d->ccFeesPending,
                'ccFeesTotal' => $d->ccFeesTotal,
                'shopAmount' => $d->shopAmount,
                'artistAmount' => $d->artistAmount,
                'hasPendingCard' => $d->hasPendingCard,
                'methods' => $this->methods($r),
                'installments' => $d->installments(),
                'isArchived' => (int) $r->isarchive === 1,
                'hasBill' => (bool) $r->bill_image,
                'consent' => $consent[$r->id] ?? ['submitted' => false, 'formId' => null, 'quoteId' => null],
            ];
        })->values()->all();
    }

    /** Full view for the detail screen, the invoice print / PDF and the receipt. */
    public function view(PaymentModel $p): array
    {
        $s = $this->settings->for($p->artist_id ? (int) $p->artist_id : null);
        $d = $this->math->derive($p, $s?->fees ?? FeeSettings::fallback());
        $customer = User::query()->find($p->customer_id, ['id', 'name', 'email', 'phone', 'walkin', 'type']);
        $appt = $p->appointment_id ? Appointment::query()->find($p->appointment_id, ['id', 'appointment_identifier', 'appointment_status', 'start_datetime']) : null;
        $actor = $p->user_id ? User::query()->find($p->user_id, ['id', 'name', 'type']) : null;
        $places = $this->placements(collect([$p->placement]));

        return [
            'id' => (int) $p->id,
            'invoiceNumber' => 'INV-'.str_pad((string) $p->id, 5, '0', STR_PAD_LEFT),
            'date' => DepositLog::day($p->date),
            'createdAt' => null,
            'updatedAt' => null,
            'isArchived' => (int) $p->isarchive === 1,
            'design' => $p->design,
            'placementId' => $p->placement && ctype_digit((string) $p->placement) ? (int) $p->placement : null,
            'placement' => $this->placementTitle($places, $p->placement),
            'notes' => $p->notes ?: null,
            'billImageUrl' => $this->fileUrl($p->bill_image),
            'status' => PaymentStatus::of($d->paid, $d->due)->value,
            'customer' => $customer
                ? ['id' => (int) $customer->id, 'name' => $p->customers_name ?: $customer->name, 'email' => Mailable::display($customer->email), 'phone' => $customer->phone, 'walkIn' => (int) $customer->walkin === 1]
                : ['id' => (int) $p->customer_id, 'name' => $p->customers_name ?: 'Customer', 'email' => null, 'phone' => null, 'walkIn' => false],
            'appointment' => $appt ? [
                'id' => (int) $appt->id,
                'identifier' => $appt->appointment_identifier,
                'status' => $appt->appointment_status,
                'startAt' => $appt->start_datetime ? Carbon::parse($appt->start_datetime)->format('Y-m-d\TH:i:s') : null,
            ] : null,
            'artist' => $s ? [
                'id' => $s->artistId,
                'name' => $s->name,
                'email' => $s->email,
                'shopName' => $s->shopName,
                'address' => $s->address,
                'avatarUrl' => $s->avatarUrl,
                'shopPercentage' => $s->fees->shopPercentage,
                'ccFees' => $s->fees->ccFees?->value,
                'ccFeesPercentage' => $s->fees->ccFeesPercentage,
                'paymentMethods' => $s->paymentMethods,
            ] : null,
            'recordedBy' => $actor ? ['id' => (int) $actor->id, 'name' => $actor->name, 'role' => strtoupper((string) $actor->type)] : null,
            'paymentMethods' => $this->methods($p),
            'tipMethod' => $p->tip_payment_method ?: null,
            'tipReimbursed' => (int) $p->tip_reimbursed === 1,
            'totals' => [
                'price' => $d->price,
                'paid' => $d->paid,
                'due' => $d->due,
                'tips' => $d->tips,
                'total' => $d->paid + $d->due,
                'shopAmount' => $d->shopAmount,
                'artistAmount' => $d->artistAmount,
                'cardGross' => $d->cardGross,
                'nonCardGross' => $d->nonCardGross,
                'ccFeesTotal' => $d->ccFeesTotal,
                'ccFeesPending' => $d->ccFeesPending,
                'tipCcFees' => $d->tipCcFees,
                'tipFeePending' => $d->tipFeePending,
                'artistNet' => $d->artistNet,
                'dueArtist' => $d->dueArtist,
                'hasPendingCard' => $d->hasPendingCard,
            ],
            'log' => array_map(fn (LogEntry $e): array => $e->toArray(), $d->log),
        ];
    }

    /** @return list<string> */
    public function methods(PaymentModel $p): array
    {
        return collect(explode(',', (string) $p->payment_method))->map(fn ($m) => PaymentMethod::key($m))->filter()->unique()->values()->all();
    }

    /** @param Collection<int, mixed> $values @return Collection<int|string, string> */
    public function placements(Collection $values): Collection
    {
        $ids = $values->filter(fn ($v) => $v !== null && ctype_digit((string) $v))->map(fn ($v): int => (int) $v)->unique();

        return $ids->isEmpty() ? collect() : Placement::query()->whereIn('id', $ids)->pluck('title', 'id');
    }

    /** @param Collection<int|string, string> $map */
    public function placementTitle(Collection $map, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $map[(int) $value] ?? (ctype_digit((string) $value) ? null : (string) $value);
    }

    private function fileUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (preg_match('#^https?://#', $path)) {
            return $path;
        }

        return url(ltrim($path, '/'));
    }
}
