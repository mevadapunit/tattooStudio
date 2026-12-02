<?php

declare(strict_types=1);

namespace App\Domain\Money\DTOs;

/** An artist's money profile: fee settings, accepted methods and the invoice header. */
final readonly class ArtistMoneySettings
{
    /** @param list<string> $paymentMethods */
    public function __construct(
        public int $artistId,
        public string $name,
        public string $email,
        public array $paymentMethods,
        public FeeSettings $fees,
        public ?string $shopName,
        public ?string $shopEmail,
        public ?string $address,
        public ?string $avatarUrl,
    ) {}
}
