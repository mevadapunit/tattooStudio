<?php

declare(strict_types=1);

namespace App\Domain\People\Queries;

use App\Models\Referral;

/** The open referral for an email being onboarded: the oldest Confirmed one, else the oldest Pending one. */
final class ReferralForEmail
{
    public function find(string $email): ?Referral
    {
        $email = strtolower(trim($email));
        if ($email === '') {
            return null;
        }
        foreach (['Confirmed', 'Pending'] as $status) {
            $referral = Referral::query()->whereRaw('LOWER(referred_email) = ?', [$email])->where('status', $status)->orderBy('id')->first();
            if ($referral !== null) {
                return $referral;
            }
        }

        return null;
    }
}
