<?php

declare(strict_types=1);

namespace App\Domain\Money\Enums;

/** Expense catalog categories (expense_items_new.expense_type holds the label). */
enum ExpenseCategory: string
{
    case Advertising = 'ADVERTISING';
    case Banking = 'BANKING';
    case Business = 'BUSINESS';
    case Education = 'EDUCATION';
    case Electronics = 'ELECTRONICS';
    case Equipment = 'EQUIPMENT';
    case HomeOffice = 'HOME_OFFICE';
    case Insurance = 'INSURANCE';
    case Meals = 'MEALS';
    case ProfessionalFees = 'PROFESSIONAL_FEES';
    case Shop = 'SHOP';
    case Software = 'SOFTWARE_SUBSCRIPTIONS';
    case Supplies = 'SUPPLIES';
    case Travel = 'TRAVEL';
    case Vehicle = 'VEHICLE';

    public function label(): string
    {
        return match ($this) {
            self::HomeOffice => 'Home Office',
            self::ProfessionalFees => 'Professional Fees',
            self::Software => 'Software & Subscriptions',
            default => ucfirst(strtolower($this->value)),
        };
    }

    /** The legacy rows store the label (sometimes in other casing): map it back. */
    public static function fromLabel(?string $label): ?self
    {
        $norm = strtolower(trim((string) $label));
        foreach (self::cases() as $c) {
            if (strtolower($c->label()) === $norm || strtolower($c->value) === str_replace([' ', '&'], ['_', ''], $norm)) {
                return $c;
            }
        }

        return null;
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c): array => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
