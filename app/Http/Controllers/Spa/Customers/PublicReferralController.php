<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Customers;

use App\Domain\Customer\Support\ShopTime;
use App\Domain\People\Enums\ReferralStatus;
use App\Domain\People\Exceptions\CustomersFailure;
use App\Domain\People\Services\Referrals;
use App\Domain\People\Support\InstagramUrl;
use App\Domain\People\Support\Phone;
use App\Domain\People\Support\ReferralToken;
use App\Http\Controllers\Spa\SpaController;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public referral landing (/referral/{token}) opened from the invitation email: show the
 * referral, accept (Pending → Confirmed, then sign up) or reject. Plus the sign-up pre-fill lookup.
 */
final class PublicReferralController extends SpaController
{
    public function __construct(private readonly ReferralToken $tokens, private readonly Referrals $service) {}

    /** GET /public/referrals/{token} */
    public function show(string $token): JsonResponse
    {
        $referral = $this->byToken($token);
        $referrer = User::query()->with('artistData')->find($referral->artist_id);
        $status = $this->service->effectiveStatus($referral);

        return response()->json([
            'state' => match (true) {
                $status->hasJoined() => 'accepted',
                $status === ReferralStatus::Confirmed => 'confirmed',
                $status === ReferralStatus::Reject => 'rejected',
                $status === ReferralStatus::Expired => 'expired',
                default => 'pending',
            },
            'firstName' => (string) $referral->referred_firstname,
            'email' => (string) $referral->referred_email,
            'expiresAt' => ShopTime::stamp($referral->getRawOriginal('expires_at')),
            'confirmedAt' => ShopTime::stamp($referral->getRawOriginal('confirmed_at')),
            'referrer' => [
                'name' => (string) ($referrer?->name ?? 'A TattooMe artist'),
                'phone' => $referrer?->phone ? Phone::format($referrer->phone) : null,
                'instagram' => InstagramUrl::for($referrer?->artistData?->insta_handle),
                'shopName' => $referrer?->artistData?->shop_name ?: null,
            ],
        ]);
    }

    /** POST /public/referrals/{token}/confirm */
    public function confirm(string $token): JsonResponse
    {
        $this->service->confirm($this->byToken($token));

        return $this->ok(['message' => 'Referral accepted successfully!', 'signupUrl' => '/join-as-artist']);
    }

    /** POST /public/referrals/{token}/reject */
    public function reject(string $token): JsonResponse
    {
        $this->service->reject($this->byToken($token));

        return $this->ok(['message' => 'Referral rejected.']);
    }

    /** POST /referrals/check-email (artist sign-up pre-fill: an open referral for this email). */
    public function checkEmail(Request $request): JsonResponse
    {
        $email = strtolower(trim((string) $request->input('email')));
        if ($email === '' || strlen($email) > 255) {
            return response()->json(['found' => false, 'data' => null]);
        }
        $open = fn (ReferralStatus $s) => Referral::query()->whereRaw('LOWER(referred_email) = ?', [$email])->where('status', $s->value)->orderBy('created_at')->get()
            ->first(fn (Referral $r): bool => ! $this->service->isExpired($r));
        $referral = $open(ReferralStatus::Confirmed) ?? $open(ReferralStatus::Pending);
        if (! $referral) {
            return response()->json(['found' => false, 'data' => null]);
        }
        $referrer = User::query()->find($referral->artist_id);

        return response()->json(['found' => true, 'data' => [
            'name' => trim($referral->referred_firstname.' '.($referral->referred_lastname ?? '')),
            'phone' => $referral->referred_phone,
            'instagram' => $referral->referred_instagram_id,
            'referralId' => (int) $referral->id,
            'referredBy' => $referrer?->name ?? 'N/A',
        ]]);
    }

    private function byToken(string $token): Referral
    {
        $id = $this->tokens->idFrom($token);

        return ($id ? Referral::query()->find($id) : null) ?? throw CustomersFailure::invalidLink();
    }
}
