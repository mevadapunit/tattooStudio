<?php

declare(strict_types=1);

namespace App\Domain\Billing\Enums;

/** Sections of the plan feature matrix, in the order the pricing page shows them. */
enum FeatureSection: string
{
    case Usage = 'USAGE';
    case Scheduling = 'SCHEDULING';
    case SoftwareFeatures = 'SOFTWARE FEATURES';
    case Communication = 'COMMUNICATION';
    case ArtistProfilePage = 'ARTIST PROFILE PAGE';
    case AdvancedFeatures = 'ADVANCED FEATURES';
    case EliteFeatures = 'ELITE FEATURES';

    /** @return list<string> */
    public static function ordered(): array
    {
        return array_map(static fn (self $s): string => $s->value, self::cases());
    }

    /** 1-based position used as the default section order (0 for custom sections). */
    public static function positionOf(string $section): int
    {
        $index = array_search(strtoupper($section), self::ordered(), true);

        return $index === false ? 0 : $index + 1;
    }
}
