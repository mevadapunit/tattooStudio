<?php

declare(strict_types=1);

namespace App\Domain\Site\Enums;

enum SitePageStatus: string
{
    case Published = 'PUBLISHED';
    case Hidden = 'HIDDEN';
}
