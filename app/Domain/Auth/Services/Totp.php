<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

/** RFC 6238 authenticator codes (SHA-1, 6 digits, 30-second steps, ±1 step of clock drift). */
final class Totp
{
    public const PERIOD = 30;

    private const WINDOW = 1;

    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function newSecret(): string
    {
        return $this->base32(random_bytes(20));
    }

    public function uri(string $secret, string $account, string $issuer = 'TattooMe'): string
    {
        return 'otpauth://totp/'.rawurlencode($issuer).':'.rawurlencode($account)
            .'?secret='.$secret.'&issuer='.rawurlencode($issuer).'&algorithm=SHA1&digits=6&period=30';
    }

    /** The matching time step, or null. */
    public function verify(string $secret, string $code, ?int $now = null): ?int
    {
        if (! preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $step = intdiv($now ?? time(), self::PERIOD);
        for ($i = -self::WINDOW; $i <= self::WINDOW; $i++) {
            if (hash_equals($this->at($secret, $step + $i), $code)) {
                return $step + $i;
            }
        }

        return null;
    }

    public function at(string $secret, int $step): string
    {
        $mac = hash_hmac('sha1', pack('N2', ($step >> 32) & 0xFFFFFFFF, $step & 0xFFFFFFFF), $this->unbase32($secret), true);
        $o = ord($mac[19]) & 0x0F;
        $bin = ((ord($mac[$o]) & 0x7F) << 24) | (ord($mac[$o + 1]) << 16) | (ord($mac[$o + 2]) << 8) | ord($mac[$o + 3]);

        return str_pad((string) ($bin % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function base32(string $bin): string
    {
        $bits = '';
        foreach (str_split($bin) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    private function unbase32(string $s): string
    {
        $bits = '';
        foreach (str_split(strtoupper((string) preg_replace('/[\s=]+/', '', $s))) as $c) {
            $i = strpos(self::ALPHABET, $c);
            if ($i !== false) {
                $bits .= str_pad(decbin($i), 5, '0', STR_PAD_LEFT);
            }
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr((int) bindec($byte));
            }
        }

        return $out;
    }
}
