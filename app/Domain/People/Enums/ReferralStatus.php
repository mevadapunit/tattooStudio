<?php

declare(strict_types=1);

namespace App\Domain\People\Enums;

use App\Domain\Customer\Support\ShopTime;

/**
 * Referral lifecycle as stored in `referrals.status` (legacy strings). The SPA uses the upper-case
 * API names (PENDING, CONFIRMED, ...), as tattoome-next does.
 */
enum ReferralStatus: string
{
    case Pending = 'Pending';
    case Confirmed = 'Confirmed';
    case Accept = 'Accept';
    case Credit = 'Credit';
    case Debit = 'Debit';
    case Reject = 'Reject';
    case Expired = 'Expired';

    /** Dollars the referrer earns when the referred artist becomes a paying member. */
    public const CREDIT_AMOUNT = 25;

    /** Days a new referral stays open. */
    public const EXPIRY_DAYS = 5;

    public function api(): string
    {
        return strtoupper($this->value);
    }

    public static function fromApi(string $value): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->api() === strtoupper($value)) {
                return $case;
            }
        }

        return null;
    }

    /** @return list<string> */
    public static function apiValues(): array
    {
        return array_map(static fn (self $s): string => $s->api(), self::cases());
    }

    /**
     * The status people see: a Pending referral whose `expires_at` (shop wall-clock) has passed is
     * Expired, even before the nightly job flips the stored value.
     */
    public static function effective(?string $stored, ?string $expiresAt): self
    {
        $status = self::tryFrom((string) $stored) ?? self::Pending;
        if ($status !== self::Pending || $expiresAt === null || $expiresAt === '') {
            return $status;
        }
        $expires = ShopTime::parse($expiresAt);

        return $expires !== null && $expires->lessThan(ShopTime::now()) ? self::Expired : $status;
    }

    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::Confirmed;
    }

    public function hasJoined(): bool
    {
        return in_array($this, [self::Accept, self::Credit, self::Debit], true);
    }

    public function earnedCredit(): bool
    {
        return $this === self::Credit || $this === self::Debit;
    }
}
