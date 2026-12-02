<?php

declare(strict_types=1);

namespace App\Domain\Money\Enums;

/** Artist payment methods. Stored lower-cased with spaces turned into "_" (legacy option values). */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Check = 'check';
    case Card = 'cc';
    case Venmo = 'venmo';
    case Zelle = 'zelle';
    case CashApp = 'cashapp';
    case PayPal = 'paypal';
    case ApplePay = 'applepay';
    case GooglePay = 'googlepay';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Check => 'Check',
            self::Card => 'Credit card',
            self::Venmo => 'Venmo',
            self::Zelle => 'Zelle',
            self::CashApp => 'Cash App',
            self::PayPal => 'PayPal',
            self::ApplePay => 'Apple Pay',
            self::GooglePay => 'Google Pay',
        };
    }

    /** "Credit Card" → "credit_card", "CC" → "cc". */
    public static function key(?string $method): string
    {
        return (string) preg_replace('/\s+/', '_', strtolower(trim((string) $method)));
    }

    /** Card payments: `cc`, and anything containing "credit" (legacy 1099 rule). */
    public static function isCard(?string $method): bool
    {
        $k = self::key($method);

        return $k === 'cc' || str_contains($k, 'credit');
    }

    public static function labelFor(?string $method): string
    {
        if ($method === null || trim($method) === '') {
            return '—';
        }
        $k = self::key($method);
        if ($known = self::tryFrom($k)) {
            return $known->label();
        }
        if ($k === 'deposit') {
            return 'Deposit';
        }

        return ucwords(str_replace('_', ' ', $k));
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $m): array => ['value' => $m->value, 'label' => $m->label()], self::cases());
    }
}
