<?php

declare(strict_types=1);

namespace App\Domain\People\DTOs;

/** Meta (Facebook / Instagram) credentials from the admin form; null secrets keep the stored ones. */
final readonly class MetaCredentials
{
    public function __construct(
        public string $appId,
        public ?string $appSecret,
        public string $facebookPageId,
        public string $facebookPageName,
        public string $instagramAccountId,
        public string $instagramUsername,
        public ?string $accessToken,
    ) {}
}
