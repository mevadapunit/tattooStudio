<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Auth;

use App\Domain\Auth\Services\SessionRegistry;
use App\Domain\Auth\Support\DeviceName;
use App\Models\Spa\Auth\UserSession;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin UserSession */
final class UserSessionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $registry = app(SessionRegistry::class);

        return [
            'id' => $this->id,
            'userAgent' => $this->user_agent,
            'device' => DeviceName::from($this->user_agent),
            'ip' => $this->ip,
            'signedInAt' => $this->stamp($this->created_at),
            'lastUsedAt' => $this->stamp($this->last_used_at),
            // Seconds since last use, for "5 minutes ago" without browser time zone drift.
            'lastUsedAgo' => $this->last_used_at ? max(0, (int) $this->last_used_at->diffInSeconds(now())) : null,
            'expiresAt' => $this->stamp($registry->expiresAt($this->resource)),
            'remembered' => (bool) $this->remembered,
            'loginAs' => (bool) $this->login_as,
            'studioAdmin' => (bool) $this->studio_admin,
            'current' => $this->id === $registry->currentId($request),
        ];
    }

    private function stamp(?CarbonInterface $at): ?string
    {
        return $at?->format('Y-m-d\TH:i:s');
    }
}
