<?php

declare(strict_types=1);

namespace App\Domain\People\Support;

use Illuminate\Support\Facades\Crypt;

/**
 * Tokens in referral email links: the encrypted referral id (opaque, can't be forged), the same
 * format the existing ReferralInvitationMail puts in its Accept / Reject buttons.
 */
final class ReferralToken
{
    public function for(int $referralId): string
    {
        return Crypt::encrypt($referralId);
    }

    public function idFrom(string $token): ?int
    {
        $token = trim($token);
        if ($token === '' || strlen($token) > 1000) {
            return null;
        }
        foreach (array_unique([$token, rawurldecode($token)]) as $candidate) {
            try {
                $id = Crypt::decrypt($candidate);
            } catch (\Throwable) {
                continue;
            }
            if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                return (int) $id;
            }
        }

        return null;
    }

    /** @return array{acceptUrl: string, rejectUrl: string} */
    public function links(int $referralId): array
    {
        $token = rawurlencode($this->for($referralId));

        return ['acceptUrl' => url("/referral/{$token}"), 'rejectUrl' => url("/referral/{$token}?action=reject")];
    }
}
