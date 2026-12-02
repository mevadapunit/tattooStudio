<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Customer;

use App\Domain\Customer\Support\MediaUrls;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Artist summary on quotes and appointments. Contact details are hidden on trial / limited tiers
 * (legacy rule).
 *
 * @mixin User
 */
final class ArtistCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var User $a */
        $a = $this->resource;
        $p = $a->artistData;
        $media = app(MediaUrls::class);
        $hide = self::contactHidden($a->id);

        return [
            'id' => $a->id,
            'name' => $a->name,
            'username' => $a->username,
            'avatarUrl' => $media->avatar($a->profile_image),
            'shopName' => $p?->shop_name ?: null,
            'shopLogoUrl' => $media->shopLogo($p?->shop_logo),
            'address' => $p?->shop_address ?: ($a->address ?: null),
            'city' => $a->city,
            'state' => $a->state,
            'zipcode' => $a->zipcode,
            'phone' => $hide ? null : $a->phone,
            'email' => $hide ? null : ($p?->shop_email ?: $a->email),
            'website' => $hide ? null : ($p?->shop_website ?: null),
            'certified' => ($p?->certified_professionals ?? 'no') === 'yes',
            'yearsInTrade' => $p?->years_in_trade !== null && $p?->years_in_trade !== '' ? (int) $p->years_in_trade : null,
            'hourlyRate' => $p?->hourly_rate !== null && $p?->hourly_rate !== '' ? (float) $p->hourly_rate : null,
        ];
    }

    /** Trial / limited tiers hide contact details. */
    public static function contactHidden(int $artistId): bool
    {
        return in_array(
            Subscription::where('user_id', $artistId)->where('is_plan_active', 1)->orderByDesc('id')->value('tier_state'),
            ['tier_t', 'tier_l'],
            true,
        );
    }
}
