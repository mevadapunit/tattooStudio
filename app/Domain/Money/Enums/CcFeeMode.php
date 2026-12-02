<?php

declare(strict_types=1);

namespace App\Domain\Money\Enums;

/** artist_data.cc_fees: who bears the card processing fee. */
enum CcFeeMode: string
{
    case ShopPays = '1';
    case Shared = '2';
    case ArtistPays = '3';

    public function label(): string
    {
        return match ($this) {
            self::ShopPays => 'Credit card fees paid by the shop',
            self::Shared => 'Credit card fees shared using the shop percentage',
            self::ArtistPays => 'Credit card fees charged to the artist',
        };
    }

    public static function fromColumn(mixed $value): ?self
    {
        return $value === null || $value === '' ? null : self::tryFrom((string) (int) $value);
    }
}
