<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\People\Artists;

use App\Domain\People\Support\Phone;
use App\Domain\People\Support\StoredFile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A sales user (list row; the detail adds stats and artists). `lastLoginAt` and `invitePending`
 * come from App\Domain\People\Queries\SalesDirectory::signals().
 *
 * @mixin User
 */
final class SalesRowResource extends JsonResource
{
    public function __construct(User $sales, private readonly ?string $lastLoginAt, private readonly bool $invitePending)
    {
        parent::__construct($sales);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var User $s */
        $s = $this->resource;

        return [
            'id' => $s->id,
            'name' => $s->name,
            'username' => $s->username,
            'email' => $s->email,
            'phone' => $s->phone,
            'phoneFormatted' => Phone::format($s->phone),
            'avatarUrl' => StoredFile::url('ProfileImage', $s->profile_image),
            'isActive' => (string) $s->status !== '0',
            'invitePending' => $this->invitePending && $this->lastLoginAt === null,
            'artistCount' => (int) ($s->getAttribute('artists_count') ?? 0),
            'lastLoginAt' => $this->lastLoginAt ? str_replace(' ', 'T', substr($this->lastLoginAt, 0, 19)) : null,
            'createdAt' => $s->created_at?->format('Y-m-d\TH:i:s'),
        ];
    }
}
