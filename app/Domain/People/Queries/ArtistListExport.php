<?php

declare(strict_types=1);

namespace App\Domain\People\Queries;

use App\Domain\Billing\DTOs\ExportColumn;
use App\Domain\Billing\DTOs\ExportSpec;
use App\Domain\People\Enums\ArtistStatus;
use App\Domain\People\Support\PlanPill;
use App\Http\Resources\Spa\People\Artists\ArtistRowResource;
use App\Models\User;

/** Export of the artists list with the same search and status tab (newest first, max 10,000). */
final class ArtistListExport
{
    public function __construct(private readonly ArtistDirectory $directory) {}

    public function spec(?string $q, ArtistStatus $status): ExportSpec
    {
        $rows = $this->directory->search($q, $status)->with(['subscription', 'createdBy'])
            ->orderByDesc('users.created_at')->limit(10000)->get();

        return new ExportSpec(
            'artists',
            'Artists',
            $status === ArtistStatus::All ? 'All artists' : "Status: {$status->value}",
            [
                new ExportColumn('id', 'ID', fn (User $a): int => (int) $a->id, width: 8),
                new ExportColumn('name', 'Name', fn (User $a): string => (string) $a->name, width: 22),
                new ExportColumn('username', 'Username', fn (User $a): string => (string) $a->username, width: 18),
                new ExportColumn('email', 'Email', fn (User $a): string => (string) $a->email, width: 30),
                new ExportColumn('phone', 'Phone', fn (User $a): string => (string) ($a->phone ?? ''), width: 15),
                new ExportColumn('location', 'Location', fn (User $a): string => implode(', ', array_filter([$a->city, $a->state])), width: 20),
                new ExportColumn('plan', 'Plan', fn (User $a): string => PlanPill::of($a->subscription)['label'], width: 15),
                new ExportColumn('expires', 'Plan expires', fn (User $a): string => $a->subscription?->expires_at ? substr((string) $a->subscription->expires_at, 0, 10) : '', width: 13),
                new ExportColumn('status', 'Status', fn (User $a): string => self::statusLabel($a), width: 18),
                new ExportColumn('salesRep', 'Sales rep', fn (User $a): string => ArtistRowResource::salesRep($a), width: 18),
                new ExportColumn('joined', 'Joined', fn (User $a): string => (string) $a->created_at?->format('Y-m-d'), width: 12),
            ],
            $rows,
        );
    }

    public static function statusLabel(User $a): string
    {
        return match (true) {
            (string) $a->status === '0' => 'Blocked',
            (int) $a->account_hold === 1 => 'On hold',
            $a->artist_verified !== 'Verified' => 'Agreement pending',
            default => 'Active',
        };
    }
}
