<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Site;

use App\Domain\Site\Enums\SitePageKind;
use App\Domain\Site\Enums\SitePageStatus;
use App\Domain\Site\Services\RedirectResolver;
use App\Domain\Site\Services\SiteChromeStore;
use App\Domain\Site\Support\Iso;
use App\Domain\Site\Support\SitePath;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Resources\Spa\Site\PublicSitePageResource;
use App\Models\Spa\Site\SitePage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/** Public reads used by the website (no sign-in). Hidden pages are not served. */
final class PublicSiteController extends SpaController
{
    public function __construct(private readonly RedirectResolver $resolver, private readonly SiteChromeStore $chrome) {}

    /** A published page, `{ redirect }` for an old address, or 404. */
    public function byPath(Request $request): JsonResponse
    {
        $result = $this->resolver->resolve((string) $request->query('path', ''));
        if (is_string($result)) {
            return response()->json(['redirect' => $result]);
        }

        return $result === null ? $this->notFound('Page') : response()->json((new PublicSitePageResource($result))->resolve($request));
    }

    /** Header & footer for every public page (null chrome: the built-in design). */
    public function chrome(): JsonResponse
    {
        return response()->json(['chrome' => $this->chrome->read()['chrome'], 'footerBlocks' => $this->chrome->footerBlocks()]);
    }

    /** Published pages (sitemap). */
    public function paths(): JsonResponse
    {
        return response()->json(SitePage::query()->where('status', SitePageStatus::Published->value)->where('kind', '!=', SitePageKind::Part->value)->orderBy('path')->get(['path', 'kind', 'noindex', 'updated_at'])
            ->map(fn (SitePage $p): array => ['path' => $p->path, 'kind' => $p->kind, 'noindex' => (bool) $p->noindex, 'updatedAt' => Iso::from($p->updated_at)])->values());
    }

    /**
     * Server-side <head> tags for a public URL (crawlers), for resources/views/spa.blade.php:
     *   {!! \App\Http\Controllers\Spa\Site\PublicSiteController::headTags(request()->path()) !!}
     * Empty string when the address is not a published site page.
     */
    public static function headTags(string $rawPath): string
    {
        try {
            $path = SitePath::normalize(urldecode($rawPath));
            $page = SitePage::query()->where('path', $path)->where('status', SitePageStatus::Published->value)->where('kind', '!=', SitePageKind::Part->value)->first();
            if ($page === null) {
                return '';
            }
            $e = fn (?string $s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
            $title = $page->seo_title ?: "{$page->title} · TattooMe";
            $url = url($path === '' ? '/' : "/{$path}");
            $image = $page->og_image ?: (is_array($page->hero) ? ($page->hero['s']['backgroundImage'] ?? null) : null);
            $tags = ["<title>{$e($title)}</title>", "<link rel=\"canonical\" href=\"{$e($url)}\">", "<meta property=\"og:title\" content=\"{$e($title)}\">", "<meta property=\"og:url\" content=\"{$e($url)}\">"];
            if ($page->seo_description) {
                $tags[] = "<meta name=\"description\" content=\"{$e($page->seo_description)}\">";
                $tags[] = "<meta property=\"og:description\" content=\"{$e($page->seo_description)}\">";
            }
            if (is_string($image) && $image !== '') {
                $tags[] = '<meta property="og:image" content="'.$e(str_starts_with($image, 'http') ? $image : url($image)).'">';
            }
            if ($page->noindex) {
                $tags[] = '<meta name="robots" content="noindex, follow">';
            }

            return implode("\n    ", $tags);
        } catch (Throwable) {
            return '';
        }
    }
}
