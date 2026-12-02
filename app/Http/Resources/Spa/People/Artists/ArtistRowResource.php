<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\People\Artists;

use App\Domain\People\Support\PlanPill;
use App\Domain\People\Support\StoredFile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of Admin › Artists / Sales › My artists (and the sales detail's artist list).
 *
 * @mixin User
 */
final class ArtistRowResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var User $a */
        $a = $this->resource;
        $plan = $a->relationLoaded('subscription') ? $a->subscription : null;

        return [
            'id' => $a->id,
            'name' => $a->name,
            'username' => $a->username,
            'email' => $a->email,
            'phone' => $a->phone,
            'city' => $a->city,
            'state' => $a->state,
            'avatarUrl' => StoredFile::url('ProfileImage', $a->profile_image),
            'isActive' => (string) $a->status !== '0',
            'accountHold' => (int) $a->account_hold === 1,
            'artistVerified' => $a->artist_verified === 'Verified',
            'createdAt' => $a->created_at?->format('Y-m-d\TH:i:s'),
            'salesRep' => self::salesRep($a),
            'plan' => PlanPill::of($plan),
            'planExpiresAt' => $plan?->expires_at ? substr((string) $plan->expires_at, 0, 10) : null,
        ];
    }

    public static function salesRep(User $a): string
    {
        if ((int) $a->created_by === 0) {
            return 'Admin';
        }
        $rep = $a->relationLoaded('createdBy') ? $a->createdBy : $a->createdBy()->first();

        return $rep ? ($rep->name ?: $rep->email) : '—';
    }
}
