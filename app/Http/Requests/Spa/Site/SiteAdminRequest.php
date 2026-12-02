<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

use App\Domain\Site\Exceptions\SiteRuleViolation;
use App\Models\Spa\Site\SitePage;
use App\Spa\SpaSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Base of the Admin › Site pages requests: authorised through SitePagePolicy for the SPA session's user. */
abstract class SiteAdminRequest extends FormRequest
{
    protected function allows(string $ability, mixed $arguments = SitePage::class): bool
    {
        return Gate::forUser(SpaSession::user())->allows($ability, $arguments);
    }

    /** The page in the route ({id}), or a 404 in the SPA's error shape. */
    public function page(): SitePage
    {
        return $this->page ??= SitePage::query()->find((int) $this->route('id')) ?? throw SiteRuleViolation::notFound('Page');
    }

    private ?SitePage $page = null;
}
