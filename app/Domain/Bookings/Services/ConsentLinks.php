<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Services;

use App\Domain\Bookings\DTOs\ConsentClaims;
use Illuminate\Support\Carbon;

/**
 * Signed, expiring consent-form links: /consent/<token>, where the token is
 * base64url({"q":quoteId,"e":expiresTs}) + "." + HMAC-SHA256 over it (keyed by APP_KEY).
 * Replaces the guessable /form-link-url/{user}/{artist}/{quote} links.
 */
final class ConsentLinks
{
    public const DAYS = 30;

    public const MAX_DAYS = 365;

    private readonly string $key;

    /** Keyed by APP_KEY unless a key is given (tests). */
    public function __construct(?string $key = null)
    {
        $this->key = $key ?? (string) config('app.key');
    }

    /** Valid until well after the appointment: at least 30 days, or 14 days past the session. */
    public function daysFor(?Carbon $appointmentAt): int
    {
        $untilSession = $appointmentAt ? (int) ceil(now()->diffInSeconds($appointmentAt, false) / 86400) + 14 : 0;

        return min(self::MAX_DAYS, max(self::DAYS, $untilSession));
    }

    public function token(int $quoteId, int $days = self::DAYS): string
    {
        $payload = $this->b64(json_encode(['k' => 'consent', 'q' => $quoteId, 'e' => now()->addDays($days)->getTimestamp()], JSON_THROW_ON_ERROR));

        return $payload.'.'.$this->b64(hash_hmac('sha256', $payload, $this->key, true));
    }

    public function url(int $quoteId, int $days = self::DAYS): string
    {
        return url('/consent/'.$this->token($quoteId, $days));
    }

    /** The claims, or 'invalid' / 'expired'. */
    public function read(string $token): ConsentClaims|string
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2 || ! preg_match('/^[A-Za-z0-9_-]+$/', $parts[0].$parts[1])) {
            return 'invalid';
        }
        [$payload, $sig] = $parts;
        if (! hash_equals($this->b64(hash_hmac('sha256', $payload, $this->key, true)), $sig)) {
            return 'invalid';
        }
        $data = json_decode((string) base64_decode(strtr($payload, '-_', '+/'), true), true);
        if (! is_array($data) || ($data['k'] ?? null) !== 'consent' || ! is_int($data['q'] ?? null) || ! is_int($data['e'] ?? null)) {
            return 'invalid';
        }
        if ($data['e'] < now()->getTimestamp()) {
            return 'expired';
        }

        return new ConsentClaims($data['q'], $data['e']);
    }

    private function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
