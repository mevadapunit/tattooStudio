<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\People\Customers;

use App\Domain\Customer\Support\ShopTime;
use App\Domain\People\Enums\ReferralStatus;
use App\Domain\People\Support\InstagramUrl;
use App\Domain\People\Support\Phone;
use App\Models\Referral;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A referral as the artist sees it (tattoome-next ReferralRow). Admin rows add the referrer and
 * the account it joined as; incoming rows add who referred me and whether I can still answer.
 *
 * @mixin Referral
 */
final class ReferralResource extends JsonResource
{
    private string $variant = 'mine';

    public static function admin(Referral $referral): self
    {
        $r = new self($referral);
        $r->variant = 'admin';

        return $r;
    }

    public static function incoming(Referral $referral): self
    {
        $r = new self($referral);
        $r->variant = 'incoming';

        return $r;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $status = ReferralStatus::effective($this->status, $this->getRawOriginal('expires_at'));
        $row = [
            'id' => (int) $this->id,
            'firstName' => (string) $this->referred_firstname,
            'lastName' => $this->referred_lastname ?: null,
            'name' => trim($this->referred_firstname.' '.($this->referred_lastname ?? '')),
            'phone' => $this->referred_phone ?: null,
            'phoneFormatted' => $this->referred_phone ? Phone::format($this->referred_phone) : '',
            'email' => (string) $this->referred_email,
            'instagram' => (string) $this->referred_instagram_id,
            'instagramUrl' => InstagramUrl::for($this->referred_instagram_id),
            'status' => $status->api(),
            'credit' => (float) $this->credit,
            'emailCount' => (int) $this->email_count,
            'expiresAt' => ShopTime::stamp($this->getRawOriginal('expires_at')),
            'confirmedAt' => ShopTime::stamp($this->getRawOriginal('confirmed_at')),
            'referredUserId' => $this->referred_user_id ? (int) $this->referred_user_id : null,
            'createdAt' => ShopTime::stamp($this->getRawOriginal('created_at')),
            'editable' => $status->isOpen(),
        ];

        return match ($this->variant) {
            'admin' => $row + [
                'referrer' => ['id' => (int) $this->artist_id, 'name' => (string) ($this->artist?->name ?? 'Deleted artist'), 'email' => (string) ($this->artist?->email ?? '')],
                'joinedAs' => $this->referred_user_id ? ['id' => (int) $this->referred_user_id, 'name' => $this->referredUser?->name] : null,
            ],
            'incoming' => $row + [
                'referredBy' => ['name' => (string) ($this->artist?->name ?? 'A TattooMe artist'), 'shopName' => $this->artist?->artistData?->shop_name ?: null],
                'actionable' => $status->isOpen(),
            ],
            default => $row,
        };
    }
}
