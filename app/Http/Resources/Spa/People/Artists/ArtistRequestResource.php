<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\People\Artists;

use App\Domain\People\Enums\ArtistRequestStatus;
use App\Domain\People\Support\Phone;
use App\Models\ArtistAccountRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A "Join as an artist" request with its derived status (ArtistRequestInbox::statuses()).
 *
 * @mixin ArtistAccountRequest
 */
final class ArtistRequestResource extends JsonResource
{
    /** @param array{status: ArtistRequestStatus, decidedAt: string|null, artistId: int|null, reason: string|null}|null $state */
    public function __construct(ArtistAccountRequest $request, private readonly ?array $state)
    {
        parent::__construct($request);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var ArtistAccountRequest $r */
        $r = $this->resource;

        return [
            'id' => $r->id,
            'firstName' => $r->first_name,
            'lastName' => $r->last_name,
            'name' => trim($r->first_name.' '.$r->last_name),
            'username' => $r->username,
            'email' => $r->email,
            'phone' => $r->phone,
            'phoneFormatted' => Phone::format($r->phone),
            'instagram' => $r->instagram,
            'instagramUrl' => self::instagramUrl($r->instagram),
            'shopAddress' => $r->shop_address,
            'referredBy' => $r->referred_by,
            'referredEmail' => $r->referred_email,
            'createdAt' => $r->created_at?->format('Y-m-d\TH:i:s'),
            'status' => $this->state['status']->value ?? 'new',
            'decidedAt' => $this->state['decidedAt'] ?? null,
            'artistId' => $this->state['artistId'] ?? null,
            'rejectReason' => $this->state['reason'] ?? null,
        ];
    }

    /** Profile link for whatever was typed: a handle, @handle or a pasted Instagram address. */
    public static function instagramUrl(?string $handle): ?string
    {
        $h = trim((string) $handle);
        if ($h === '') {
            return null;
        }
        if (preg_match('~^(?:https?://)?(?:www\.|m\.)?instagram\.com/(?:stories/)?(?!(?:p|reel|reels|tv|explore)(?:[/?#]|$))([A-Za-z0-9._]+)~i', $h, $m) && strtolower($m[1]) !== 'stories') {
            return 'https://www.instagram.com/'.$m[1];
        }
        if (preg_match('~^https?://~i', $h)) {
            return $h;
        }

        return 'https://www.instagram.com/'.ltrim($h, '@');
    }
}
