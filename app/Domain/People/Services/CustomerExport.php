<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\Billing\DTOs\ExportColumn;
use App\Domain\Billing\DTOs\ExportSpec;
use App\Domain\Customer\Support\ShopTime;
use App\Domain\People\Enums\CustomerListType;
use App\Domain\People\Support\Phone;
use Illuminate\Database\Eloquent\Builder;

/** Admin › Customers export (Excel / CSV / PDF through the shared export dialog). */
final class CustomerExport
{
    private const LIMIT = 10000;

    public function spec(Builder $query, CustomerListType $type): ExportSpec
    {
        $rows = $query->leftJoin('users as creator', 'creator.id', '=', 'users.created_by')
            ->orderByDesc('users.id')->limit(self::LIMIT)
            ->get(['users.id', 'users.name', 'users.username', 'users.email', 'users.phone', 'users.city', 'users.state', 'users.zipcode', 'users.walkin', 'users.from_type', 'users.created_by', 'users.created_at', 'creator.name as creator_name']);

        return new ExportSpec('customers', 'Customers', $type->subtitle(), [
            new ExportColumn('id', 'ID', fn ($c) => (int) $c->id, width: 8),
            new ExportColumn('name', 'Name', fn ($c) => (string) $c->name, width: 22),
            new ExportColumn('username', 'Username', fn ($c) => (string) $c->username, width: 18),
            new ExportColumn('email', 'Email', fn ($c) => (string) $c->email, width: 30),
            new ExportColumn('phone', 'Phone', fn ($c) => Phone::format($c->phone), width: 15),
            new ExportColumn('type', 'Type', fn ($c) => CustomerJourney::isWalkIn($c) ? 'Walk-in' : 'Registered', width: 11),
            new ExportColumn('location', 'Location', fn ($c) => implode(', ', array_filter([$c->city, $c->state, $c->zipcode])), width: 20),
            new ExportColumn('createdBy', 'Created by', fn ($c) => $c->created_by ? (string) ($c->creator_name ?? '') : 'Self sign-up', width: 18),
            new ExportColumn('joined', 'Joined', fn ($c) => (string) ShopTime::day($c->created_at), width: 12),
        ], $rows);
    }
}
