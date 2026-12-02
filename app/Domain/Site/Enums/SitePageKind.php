<?php

declare(strict_types=1);

namespace App\Domain\Site\Enums;

/** CONTENT: block pages imported from tattoome.net · APP: the app's own public pages (banner, texts, SEO) · PART: the custom footer design. */
enum SitePageKind: string
{
    case Content = 'CONTENT';
    case App = 'APP';
    case Part = 'PART';
}
