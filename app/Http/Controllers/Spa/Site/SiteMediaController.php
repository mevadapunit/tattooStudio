<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Site;

use App\Domain\Site\Services\SiteMediaStore;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Site\UploadSiteMediaRequest;
use App\Http\Requests\Spa\Site\ViewSiteRequest;
use App\Http\Resources\Spa\Site\SiteMediaResource;
use App\Models\Spa\Site\SiteMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/** The page editor's media library: list (newest first, 48 a page) and upload. */
final class SiteMediaController extends SpaController
{
    public function __construct(private readonly SiteMediaStore $media) {}

    public function index(ViewSiteRequest $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $kind = (string) $request->query('kind', 'all');
        $query = SiteMedia::query()
            ->when(in_array($kind, ['image', 'video'], true), fn (Builder $w) => $w->where('kind', $kind))
            ->when($q !== '', fn (Builder $w) => $w->where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%'));
        $request->query->set('pageSize', (string) min(100, max(1, (int) $request->query('pageSize', '48'))));

        return response()->json($this->paginate($query, $request, ['createdAt' => 'created_at', 'name' => 'name'], fn (SiteMedia $m): array => (new SiteMediaResource($m))->resolve($request), '-createdAt'));
    }

    public function store(UploadSiteMediaRequest $request): JsonResponse
    {
        $media = $this->media->store($request->file('file'), $this->user()?->id);

        return response()->json((new SiteMediaResource($media))->resolve($request));
    }
}
