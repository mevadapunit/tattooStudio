<?php

declare(strict_types=1);

namespace App\Domain\Site\Queries;

use App\Domain\Site\Enums\SitePageKind;
use App\Domain\Site\Enums\SitePageStatus;
use App\Models\Spa\Site\SitePage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Admin › Site pages list: search, type and status filters (the footer design part is never listed). */
final class SitePageListQuery
{
    /** @return Builder<SitePage> */
    public function build(string $q, string $kind, string $status): Builder
    {
        $q = trim($q);

        return SitePage::query()
            ->when(in_array($kind, [SitePageKind::Content->value, SitePageKind::App->value], true), fn (Builder $w) => $w->where('kind', $kind), fn (Builder $w) => $w->where('kind', '!=', SitePageKind::Part->value))
            ->when(SitePageStatus::tryFrom($status) !== null, fn (Builder $w) => $w->where('status', $status))
            ->when($q !== '', function (Builder $w) use ($q): void {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
                $w->where(fn (Builder $x) => $x->where('title', 'like', $like)->orWhere('path', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], ltrim($q, '/')).'%')->orWhere('seo_title', 'like', $like));
            });
    }

    /** @return array{all: int, CONTENT: int, APP: int, PUBLISHED: int, HIDDEN: int} */
    public function counts(): array
    {
        $rows = SitePage::query()->where('kind', '!=', SitePageKind::Part->value)->select('kind', 'status', DB::raw('count(*) as n'))->groupBy('kind', 'status')->get();
        $n = fn (?string $k = null, ?string $s = null): int => (int) $rows->filter(fn (SitePage $r): bool => ($k === null || $r->kind === $k) && ($s === null || $r->status === $s))->sum('n');

        return ['all' => $n(), 'CONTENT' => $n('CONTENT'), 'APP' => $n('APP'), 'PUBLISHED' => $n(null, 'PUBLISHED'), 'HIDDEN' => $n(null, 'HIDDEN')];
    }

    /** Every published page's address and name (link picker in the editor). @return list<array{path: string, title: string}> */
    public function links(): array
    {
        return SitePage::query()->where('status', SitePageStatus::Published->value)->where('kind', '!=', SitePageKind::Part->value)->orderBy('path')->get(['path', 'title'])
            ->map(fn (SitePage $p): array => ['path' => '/'.$p->path, 'title' => $p->title])->values()->all();
    }
}
