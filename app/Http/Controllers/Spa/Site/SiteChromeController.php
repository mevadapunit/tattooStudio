<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Site;

use App\Domain\Site\Enums\SitePageKind;
use App\Domain\Site\Exceptions\SiteRuleViolation;
use App\Domain\Site\Services\SiteChromeStore;
use App\Domain\Site\Support\BlockTree;
use App\Domain\Site\Support\Iso;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Site\CreateFooterPageRequest;
use App\Http\Requests\Spa\Site\ManageSiteRequest;
use App\Http\Requests\Spa\Site\SaveSiteChromeRequest;
use App\Http\Requests\Spa\Site\ViewSiteRequest;
use Illuminate\Http\JsonResponse;

/** Admin › Site pages › Header & footer (ADMIN only). */
final class SiteChromeController extends SpaController
{
    public function __construct(private readonly SiteChromeStore $chrome) {}

    public function show(ViewSiteRequest $request): JsonResponse
    {
        $part = $this->chrome->footerPart();

        return response()->json($this->chrome->read() + [
            'footerPage' => $part?->kind === SitePageKind::Part->value
                ? ['id' => $part->id, 'updatedAt' => Iso::from($part->updated_at), 'blockCount' => BlockTree::count($part->blocks)]
                : null,
        ]);
    }

    public function update(SaveSiteChromeRequest $request): JsonResponse
    {
        [$chrome, $errors] = $this->chrome->validate($request->input('chrome'));
        if ($errors) {
            $fields = [];
            foreach ($errors as $key => $message) {
                $fields["chrome.{$key}"] = $message;
            }
            throw SiteRuleViolation::invalid((string) reset($errors), $fields);
        }
        $updatedAt = $this->chrome->save($chrome, $request->has('baseUpdatedAt'), $request->input('baseUpdatedAt'));

        return $this->ok(['updatedAt' => $updatedAt, 'message' => 'Header & footer saved and published.']);
    }

    /** Back to the website's built-in header & footer. */
    public function destroy(ManageSiteRequest $request): JsonResponse
    {
        $this->chrome->reset();

        return $this->ok(['message' => 'Header & footer reset to the original design.']);
    }

    /** The page that holds the custom footer design (made on first use, starting from `blocks`). */
    public function footerPage(CreateFooterPageRequest $request): JsonResponse
    {
        $page = $this->chrome->footerPage($request->validated('blocks'), $this->user()?->id);

        return response()->json(['id' => $page->id]);
    }
}
