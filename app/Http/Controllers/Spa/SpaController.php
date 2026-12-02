<?php

namespace App\Http\Controllers\Spa;

use App\Domain\Spa\Enums\PanelRole;
use App\Domain\Spa\Queries\ArtistScope;
use App\Http\Controllers\Controller;
use App\Http\Middleware\SpaAuthenticate;
use App\Models\User;
use App\Spa\SpaSession;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Base class for /spa-api controllers. Shared helpers only; every module keeps its own logic.
 *
 *  - $this->user(), $this->role(), $this->isStudioAdmin()
 *  - $this->artistScope($query, 'artist_id')  ARTIST → own rows, SALES → their artists, ADMIN → all
 *    (optionally narrowed by ?artistId=). $this->scopedArtistIds() for raw id lists.
 *  - $this->paginate($query, $request, $sortMap, $map) → { data, meta: { page, pageSize, total, lastPage } }
 *  - $this->fail(404, 'NOT_FOUND', 'Message') throws a JSON error in the SPA's error shape.
 *  - $this->stamp($dt) / $this->day($date): shop wall-clock strings (America/Los_Angeles, no offset).
 */
abstract class SpaController extends Controller
{
    protected const TZ = 'America/Los_Angeles';

    protected function user(): ?User
    {
        return SpaSession::user();
    }

    protected function role(): ?string
    {
        return SpaSession::role();
    }

    protected function isStudioAdmin(): bool
    {
        return SpaSession::isStudioAdmin();
    }

    /**
     * Artist ids the current user may see, or null for "all" (admin without a filter).
     * Sales see the artists they created (users.created_by), like the Blade app.
     */
    protected function scopedArtistIds(?Request $request = null): ?Collection
    {
        $requested = $request?->integer('artistId') ?: null;

        return app(ArtistScope::class)->ids($this->user(), PanelRole::tryFrom((string) $this->role()), $requested);
    }

    /** Limit an artist-owned query to what the current user may see. */
    protected function artistScope(EloquentBuilder|QueryBuilder $query, string $column = 'artist_id', ?Request $request = null): EloquentBuilder|QueryBuilder
    {
        $ids = $this->scopedArtistIds($request);

        return $ids === null ? $query : $query->whereIn($column, $ids);
    }

    /** True when the current user may act on rows of this artist. */
    protected function canSeeArtist(?int $artistId): bool
    {
        return app(ArtistScope::class)->allows($this->user(), PanelRole::tryFrom((string) $this->role()), $artistId);
    }

    /**
     * Paginated list. `?page=&pageSize=&sort=-created_at`. Only keys of $sortMap can be sorted on
     * (key => column). $map turns each model/row into the JSON row.
     */
    protected function paginate(EloquentBuilder|QueryBuilder $query, Request $request, array $sortMap = [], ?callable $map = null, string $defaultSort = '-id'): array
    {
        $sort = (string) $request->query('sort', $defaultSort);
        $desc = str_starts_with($sort, '-');
        $key = ltrim($sort, '-');
        if (isset($sortMap[$key])) {
            $query->orderBy($sortMap[$key], $desc ? 'desc' : 'asc');
        } elseif ($sortMap === [] || $key === 'id') {
            $query->orderBy($query instanceof EloquentBuilder ? $query->getModel()->getTable().'.id' : 'id', $desc ? 'desc' : 'asc');
        }

        $pageSize = min(100, max(5, (int) $request->query('pageSize', 20)));
        $page = max(1, (int) $request->query('page', 1));
        $p = $query->paginate($pageSize, ['*'], 'page', $page);

        return [
            'data' => $map ? collect($p->items())->map($map)->values() : $p->items(),
            'meta' => ['page' => $p->currentPage(), 'pageSize' => $p->perPage(), 'total' => $p->total(), 'lastPage' => $p->lastPage()],
        ];
    }

    /** Throw a JSON error: { error: { code, message, meta } }. */
    protected function fail(int $status, string $code, string $message, array $meta = []): never
    {
        throw new HttpResponseException(SpaAuthenticate::error($status, $code, $message, $meta));
    }

    protected function notFound(string $what = 'This item'): never
    {
        $this->fail(404, 'NOT_FOUND', "{$what} was not found.");
    }

    protected function ok(array $extra = []): JsonResponse
    {
        return response()->json(['ok' => true] + $extra);
    }

    protected function stamp($value): ?string
    {
        if (! $value) {
            return null;
        }
        try {
            $date = $value instanceof Carbon ? $value : Carbon::parse($value, self::TZ);
        } catch (\Throwable) {
            return null;
        }

        return $date->format('Y-m-d\TH:i:s');
    }

    protected function day($value): ?string
    {
        if (! $value) {
            return null;
        }
        try {
            return ($value instanceof Carbon ? $value : Carbon::parse($value, self::TZ))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /** Public URL for a stored file path relative to public/ (null when the file is missing). */
    protected function fileUrl(?string $relative): ?string
    {
        if (! $relative) {
            return null;
        }
        if (preg_match('#^https?://#', $relative)) {
            return $relative;
        }

        return asset(ltrim($relative, '/'));
    }
}
