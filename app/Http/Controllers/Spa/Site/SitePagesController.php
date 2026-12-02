<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Site;

use App\Domain\Site\Queries\EditorNames;
use App\Domain\Site\Queries\SitePageListQuery;
use App\Domain\Site\Services\SitePagePublisher;
use App\Domain\Site\Support\Iso;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Site\DeleteRedirectRequest;
use App\Http\Requests\Spa\Site\DeleteSitePageRequest;
use App\Http\Requests\Spa\Site\ListSitePagesRequest;
use App\Http\Requests\Spa\Site\StoreSitePageRequest;
use App\Http\Requests\Spa\Site\UpdateSitePageRequest;
use App\Http\Requests\Spa\Site\UpdateSitePageStatusRequest;
use App\Http\Requests\Spa\Site\ViewSiteRequest;
use App\Http\Resources\Spa\Site\SitePageListResource;
use App\Http\Resources\Spa\Site\SitePageResource;
use App\Http\Resources\Spa\Site\SitePageRevisionResource;
use App\Models\Spa\Site\SitePage;
use App\Models\Spa\Site\SitePageRevision;
use Illuminate\Http\JsonResponse;

/** Admin › Site pages: the list, the editor's reads and writes, revisions and redirects (ADMIN only). */
final class SitePagesController extends SpaController
{
    private const SORT = ['title' => 'title', 'path' => 'path', 'updatedAt' => 'updated_at', 'createdAt' => 'created_at'];

    public function __construct(private readonly SitePagePublisher $publisher, private readonly SitePageListQuery $pages, private readonly EditorNames $names) {}

    public function index(ListSitePagesRequest $request): JsonResponse
    {
        $query = $this->pages->build((string) $request->query('q', ''), (string) $request->query('kind', 'all'), (string) $request->query('status', 'all'));
        $result = $this->paginate($query, $request, self::SORT, null, 'path');
        $names = $this->names->for(collect($result['data'])->pluck('updated_by_id'));
        $result['data'] = collect($result['data'])->map(function (SitePage $p) use ($names, $request): array {
            $row = new SitePageListResource($p);
            $row->updatedBy = $p->updated_by_id ? ($names[$p->updated_by_id] ?? null) : null;

            return $row->resolve($request);
        })->values();

        return response()->json($result);
    }

    public function counts(ViewSiteRequest $request): JsonResponse
    {
        return response()->json($this->pages->counts());
    }

    public function links(ViewSiteRequest $request): JsonResponse
    {
        return response()->json($this->pages->links());
    }

    public function show(ViewSiteRequest $request): JsonResponse
    {
        return response()->json($this->full($request->page(), $request));
    }

    public function store(StoreSitePageRequest $request): JsonResponse
    {
        $copyId = $request->integer('copyFromId') ?: null;
        $copyFrom = $copyId ? (SitePage::query()->find($copyId) ?? $this->notFound('Page to copy')) : null;
        $page = $this->publisher->create(trim((string) $request->validated('title')), (string) $request->validated('path'), $copyFrom, $this->user()?->id);

        return response()->json(['id' => $page->id, 'message' => 'Page created. It stays hidden until you publish it.']);
    }

    public function update(UpdateSitePageRequest $request): JsonResponse
    {
        $saved = $this->publisher->save($request->page(), $request->toInput(), $this->user()?->id);

        return $this->ok(['message' => 'Page saved and published.', 'page' => $saved->toArray()]);
    }

    public function status(UpdateSitePageStatusRequest $request): JsonResponse
    {
        $status = $request->status();
        $page = $this->publisher->setStatus($request->page(), $status, $this->user()?->id);

        return $this->ok([
            'path' => $page->path,
            'updatedAt' => Iso::from($page->updated_at),
            'message' => $status->value === 'PUBLISHED' ? 'Page published.' : 'Page hidden from the website.',
        ]);
    }

    public function destroy(DeleteSitePageRequest $request): JsonResponse
    {
        $page = $request->page();
        $this->publisher->delete($page);

        return $this->ok(['path' => $page->path, 'message' => 'Page deleted.']);
    }

    public function revisions(ViewSiteRequest $request): JsonResponse
    {
        $rows = SitePageRevision::query()->where('page_id', $request->page()->id)->orderByDesc('created_at')->orderByDesc('id')->take(SitePagePublisher::MAX_REVISIONS)->get();
        $names = $this->names->for($rows->pluck('created_by_id'));

        return response()->json($rows->map(function (SitePageRevision $r) use ($names, $request): array {
            $row = new SitePageRevisionResource($r);
            $row->by = $r->created_by_id ? ($names[$r->created_by_id] ?? null) : null;

            return $row->resolve($request);
        })->values());
    }

    /** A revision's content, loaded into the editor (saving it is what restores it). */
    public function revision(ViewSiteRequest $request, int $id, int $revId): JsonResponse
    {
        $revision = SitePageRevision::query()->where('page_id', $request->page()->id)->find($revId) ?? $this->notFound('Revision');

        return response()->json(['id' => $revision->id, 'createdAt' => Iso::from($revision->created_at), 'data' => $revision->data]);
    }

    public function deleteRedirect(DeleteRedirectRequest $request): JsonResponse
    {
        $from = $this->publisher->removeRedirect($request->page(), (string) $request->validated('fromPath'));

        return $this->ok(['path' => $from, 'message' => "/{$from} no longer redirects."]);
    }

    /** @return array<string, mixed> */
    private function full(SitePage $page, ViewSiteRequest $request): array
    {
        $resource = new SitePageResource($page);
        $resource->updatedBy = $page->updated_by_id ? ($this->names->for([$page->updated_by_id])[$page->updated_by_id] ?? null) : null;

        return $resource->resolve($request);
    }
}
