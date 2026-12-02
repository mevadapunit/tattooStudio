<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Enums;

/** advertise_here.status as stored by Laravel ("Pending" …); the API uses PENDING / APPROVED / REJECTED. */
enum ReviewStatus: string
{
    case Pending = 'Pending';
    case Approved = 'Approved';
    case Rejected = 'Rejected';

    public static function fromApi(string $value): self
    {
        return self::from(ucfirst(strtolower($value)));
    }

    public function api(): string
    {
        return strtoupper($this->value);
    }
}
