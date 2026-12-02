<?php

declare(strict_types=1);

namespace App\Domain\Auth\DTOs;

/** New backup codes: the plain codes (shown once) and their hashes (stored). */
final readonly class BackupCodes
{
    /**
     * @param  list<string>  $codes
     * @param  list<string>  $hashes
     */
    public function __construct(public array $codes, public array $hashes) {}
}
