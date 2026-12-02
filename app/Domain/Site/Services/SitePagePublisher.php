<?php

declare(strict_types=1);

namespace App\Domain\Site\Services;

use App\Domain\Site\DTOs\PageInput;
use App\Domain\Site\DTOs\SavedPage;
use App\Domain\Site\Enums\SitePageKind;
use App\Domain\Site\Enums\SitePageStatus;
use App\Domain\Site\Exceptions\SiteRuleViolation;
use App\Domain\Site\Support\Iso;
use App\Domain\Site\Support\SitePath;
use App\Models\Spa\Site\SitePage;
use App\Models\Spa\Site\SitePageRedirect;
use App\Models\Spa\Site\SitePageRevision;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Creating, saving, publishing and deleting site pages (tattoome-next admin/site-pages.ts). Every save keeps
 * a revision (the last 30); changing a page's address leaves a redirect from the old one. All HTML is
 * sanitized before it is stored.
 */
final class SitePagePublisher
{
    public const MAX_REVISIONS = 30;

    public function __construct(private readonly HtmlSanitizer $sanitizer) {}

    public function assertPathFree(string $path, ?int $pageId = null): void
    {
        $problem = SitePath::problem($path);
        if ($problem !== null) {
            throw SiteRuleViolation::invalid($problem, ['path' => $problem]);
        }
        $taken = SitePage::query()->where('path', $path)->first(['id', 'title']);
        if ($taken !== null && $taken->id !== $pageId) {
            throw SiteRuleViolation::conflict("\"/{$path}\" is already used by \"{$taken->title}\".", ['path' => 'This address is already used by another page.']);
        }
    }

    /** A new content page (hidden until published), optionally copied from another content page. */
    public function create(string $title, string $path, ?SitePage $copyFrom, ?int $userId): SitePage
    {
        $this->assertPathFree($path);
        if ($copyFrom !== null && $copyFrom->kind !== SitePageKind::Content->value) {
            throw SiteRuleViolation::badRequest('Only content pages can be copied.');
        }
        $page = SitePage::query()->create([
            'kind' => SitePageKind::Content->value,
            'path' => $path,
            'title' => $title,
            'status' => SitePageStatus::Hidden->value,
            'hero' => $copyFrom?->hero ?? ['title' => $title],
            'blocks' => $copyFrom?->blocks ?? [],
            'seo_title' => $copyFrom?->seo_title ? $title : null,
            'seo_description' => $copyFrom?->seo_description,
            'og_image' => $copyFrom?->og_image,
            'updated_by_id' => $userId,
        ]);
        $this->log('create', $page->id, ['path' => $path, 'copyFromId' => $copyFrom?->id]);

        return $page;
    }

    public function save(SitePage $page, PageInput $in, ?int $userId): SavedPage
    {
        if ($in->baseUpdatedAt !== null && $in->baseUpdatedAt !== '' && $in->baseUpdatedAt !== Iso::from($page->updated_at)) {
            throw SiteRuleViolation::conflict('Someone else saved this page after you opened it. Reload to see their changes (your edits stay in this tab until you reload).');
        }
        $path = $page->path;
        if ($in->path !== null) {
            $next = SitePath::normalize($in->path);
            if ($next !== $page->path) {
                if ($page->locked_path) {
                    throw new SiteRuleViolation(400, 'BAD_REQUEST', "This page's address is fixed by the app and can't be changed.", ['path' => "This address can't be changed."]);
                }
                $this->assertPathFree($next, $page->id);
                $path = $next;
            }
        }
        $isApp = $page->kind === SitePageKind::App->value;
        if ($isApp && ! empty($in->blocks)) {
            throw SiteRuleViolation::badRequest('App pages have no content blocks to save.');
        }
        $clean = $this->sanitizer->page(['hero' => $in->hero, 'blocks' => $in->blocks, 'fields' => $in->fields]);
        $oldPath = $page->path;

        DB::transaction(function () use ($page, $in, $clean, $path, $isApp, $userId): void {
            SitePageRevision::query()->create(['page_id' => $page->id, 'data' => $page->snapshot(), 'created_by_id' => $userId]);
            $stale = SitePageRevision::query()->where('page_id', $page->id)->orderByDesc('created_at')->orderByDesc('id')->skip(self::MAX_REVISIONS)->take(1000)->pluck('id');
            if ($stale->isNotEmpty()) {
                SitePageRevision::query()->whereIn('id', $stale)->delete();
            }
            if ($path !== $page->path) {
                // The new address may be an old address of this page: it stops redirecting.
                SitePageRedirect::query()->where('from_path', $path)->delete();
                SitePageRedirect::query()->updateOrCreate(['from_path' => $page->path], ['page_id' => $page->id]);
            }
            $page->title = $in->title;
            $page->path = $path;
            if ($in->sent('hero')) {
                $page->hero = $clean['hero'];
            }
            if ($in->sent('blocks') && ! $isApp) {
                $page->blocks = $clean['blocks'] ?? [];
            }
            if ($in->sent('fields') && $isApp) {
                $page->fields = $clean['fields'] ?? [];
            }
            foreach (['seoTitle' => 'seo_title', 'seoDescription' => 'seo_description', 'ogImage' => 'og_image'] as $field => $column) {
                if ($in->sent($field)) {
                    $value = trim((string) $in->{$field});
                    $page->{$column} = $value === '' || ($field === 'ogImage' && preg_match('/^\s*(?:javascript|vbscript|data:)/i', $value) === 1) ? null : $value;
                }
            }
            if ($in->noindex !== null) {
                $page->noindex = $in->noindex;
            }
            if ($in->status !== null) {
                $page->status = $in->status->value;
            }
            $page->updated_by_id = $userId;
            $page->updated_at = now();
            $page->save();
        });
        $this->log('update', $page->id, ['path' => $path] + ($path !== $oldPath ? ['from' => $oldPath] : []));

        return new SavedPage($page->id, $page->path, $oldPath, (string) Iso::from($page->updated_at));
    }

    public function setStatus(SitePage $page, SitePageStatus $status, ?int $userId): SitePage
    {
        if ($page->kind === SitePageKind::App->value && $status === SitePageStatus::Hidden) {
            throw SiteRuleViolation::badRequest("App pages can't be hidden here: they are part of the app.");
        }
        if ($page->kind === SitePageKind::Part->value) {
            throw SiteRuleViolation::badRequest('The footer design is turned on or off under Header & footer.');
        }
        $page->status = $status->value;
        $page->updated_by_id = $userId;
        $page->updated_at = now();
        $page->save();
        $this->log('status', $page->id, ['status' => $status->value]);

        return $page;
    }

    public function delete(SitePage $page): void
    {
        if ($page->kind === SitePageKind::App->value || $page->locked_path) {
            throw SiteRuleViolation::badRequest("This page is part of the app and can't be deleted. You can hide content pages instead.");
        }
        $page->delete();
        $this->log('delete', $page->id, ['path' => $page->path, 'title' => $page->title]);
    }

    public function removeRedirect(SitePage $page, string $fromPath): string
    {
        $from = SitePath::normalize($fromPath);
        $removed = SitePageRedirect::query()->where('page_id', $page->id)->where('from_path', $from)->delete();
        if ($removed === 0) {
            throw SiteRuleViolation::notFound('Redirect');
        }
        $this->log('redirect_delete', $page->id, ['fromPath' => $from]);

        return $from;
    }

    /** @param array<string, mixed> $meta */
    private function log(string $action, int|string $id, array $meta = []): void
    {
        Log::info("site_pages.{$action}", ['id' => $id] + $meta);
    }
}
