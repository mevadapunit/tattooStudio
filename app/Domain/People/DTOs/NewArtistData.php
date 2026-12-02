<?php

declare(strict_types=1);

namespace App\Domain\People\DTOs;

/** Admin / sales "Create artist": the profile plus the account fields that are set once. */
final readonly class NewArtistData
{
    public function __construct(
        public ArtistProfileData $profile,
        public string $name,
        public string $username,
        public string $email,
        public ?string $password,
        public ?int $requestId,
    ) {}

    /** @param  array<string, mixed>  $v */
    public static function fromValidated(array $v): self
    {
        return new self(
            profile: ArtistProfileData::fromValidated($v),
            name: trim((string) $v['name']),
            username: trim((string) $v['username']),
            email: strtolower(trim((string) $v['email'])),
            password: isset($v['password']) && $v['password'] !== '' ? (string) $v['password'] : null,
            requestId: isset($v['requestId']) ? (int) $v['requestId'] : null,
        );
    }
}
