<?php

declare(strict_types=1);

namespace App\Domain\Customer\Support;

/** Quote Now option lists. Legacy values are stored verbatim, so the labels must stay exactly these. */
final class QuoteOptions
{
    public const SIZES = [
        'Tiny/Micro - Under 2"',
        'Credit Card Size - about 3 1/2" x 2"',
        'Palm Size - about 4" - 5"',
        'Hand Size - about 6" - 7"',
        'Forearm Piece / medium-large - about 8" - 10"',
        'Half sleeve / large - about 10"+',
        'Full sleeve / very large',
        'Full Back',
        'Have not decided',
    ];

    public const COLORS = ['Black & Grey', 'Color', 'Full Color', 'Realism'];

    public const AGE_GROUPS = ['18-30', '31-40', '41+'];

    public const BUDGETS = ['Under $100', '$100 - $200', '$200 - $500', '$500 - $1000', 'Over $1000'];

    public const TIMEFRAMES = ['Next few days', 'Next week', 'Next month', "I'm flexible"];

    /** @return array<string, list<string>> */
    public static function all(): array
    {
        return [
            'sizes' => self::SIZES,
            'colors' => self::COLORS,
            'ageGroups' => self::AGE_GROUPS,
            'budgets' => self::BUDGETS,
            'timeframes' => self::TIMEFRAMES,
        ];
    }
}
