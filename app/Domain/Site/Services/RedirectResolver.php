<?php

declare(strict_types=1);

namespace App\Domain\Site\Services;

use App\Domain\Site\Enums\SitePageKind;
use App\Domain\Site\Enums\SitePageStatus;
use App\Domain\Site\Support\SitePath;
use App\Models\Spa\Site\SitePage;
use App\Models\Spa\Site\SitePageRedirect;

/** What the website shows at an address: a published page, the new address of a renamed page, or nothing. */
final class RedirectResolver
{
    /** @return SitePage|string|null the page, a redirect target ("/new-path"), or null (404) */
    public function resolve(string $rawPath): SitePage|string|null
    {
        $path = SitePath::normalize(mb_substr($rawPath, 0, 300));
        $page = SitePage::query()->where('path', $path)->first();
        if ($page !== null) {
            return $page->status === SitePageStatus::Published->value && $page->kind !== SitePageKind::Part->value ? $page : null;
        }
        $redirect = SitePageRedirect::query()->with('page:id,path,status')->where('from_path', $path)->first();

        return $redirect?->page?->status === SitePageStatus::Published->value ? '/'.$redirect->page->path : null;
    }
}
