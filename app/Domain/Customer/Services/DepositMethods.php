<?php

declare(strict_types=1);

namespace App\Domain\Customer\Services;

use App\Domain\Customer\Support\MediaUrls;
use App\Models\User;

/** Where to pay the deposit: Zelle first, then PayPal, then whatever else the artist accepts (never cash). */
final class DepositMethods
{
    public function __construct(private readonly MediaUrls $media) {}

    /** @return array{zelle: ?array<string, ?string>, paypal: ?array{name: string}, methods: list<string>} */
    public function for(?User $artist): array
    {
        $p = $artist?->artistData;
        $others = array_filter(array_map('trim', explode(',', (string) ($p?->payment_method ?? ''))));
        $seen = [];
        $methods = [];
        foreach (['Zelle', ...($p?->paypal_name ? ['PayPal'] : []), ...$others] as $m) {
            $label = $this->label($m);
            $key = strtolower($label);
            if ($key === 'cash' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $methods[] = $label;
        }
        $qr = $this->media->zelleQr($p?->zelle_qr_code);

        return [
            'zelle' => $p && ($p->zelle_email || $p->zelle_phone || $qr) ? ['email' => $p->zelle_email ?: null, 'phone' => $p->zelle_phone ?: null, 'qrCodeUrl' => $qr] : null,
            'paypal' => $p?->paypal_name ? ['name' => (string) $p->paypal_name] : null,
            'methods' => $methods,
        ];
    }

    /** Legacy spellings ("Venomo", "paypal", "Cash App") → one label each. */
    public function label(string $method): string
    {
        $k = strtolower(preg_replace('/[^a-z]/i', '', $method));

        return match ($k) {
            'zelle' => 'Zelle',
            'paypal' => 'PayPal',
            'venmo', 'venomo' => 'Venmo',
            'cashapp' => 'Cash App',
            'applepay' => 'Apple Pay',
            'googlepay' => 'Google Pay',
            'cash' => 'Cash',
            'card', 'creditcard', 'debitcard', 'creditdebitcard' => 'Card',
            default => ucfirst(trim($method)),
        };
    }
}
