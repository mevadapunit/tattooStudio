<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Enums;

/** contact_us.eUserType: who wrote the message. The API speaks the reference's upper-case names. */
enum ContactUserType: string
{
    case Customer = 'customer';
    case Artist = 'artist';

    public static function fromApi(string $value): self
    {
        return self::from(strtolower($value));
    }

    public function api(): string
    {
        return strtoupper($this->value);
    }

    public function label(): string
    {
        return $this === self::Artist ? 'Tattoo Artist' : 'Customer';
    }
}
