<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Search;

use App\Domain\Search\Services\GlobalSearch;
use App\Domain\Search\Services\SearchContextFactory;
use App\Domain\Spa\Enums\PanelRole;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Search\GlobalSearchRequest;
use App\Http\Resources\Spa\Search\SearchGroupResource;
use Illuminate\Http\JsonResponse;

/** GET /spa-api/search: global search for the header box and ⌘K (see App\Domain\Search). */
final class SearchController extends SpaController
{
    public function __invoke(GlobalSearchRequest $request, GlobalSearch $search, SearchContextFactory $contexts): JsonResponse
    {
        $ctx = $contexts->forUser($this->user(), PanelRole::from((string) $this->role()), $this->isStudioAdmin());
        $groups = $search->search($request->term(), $request->scope(), $ctx);

        return response()->json([
            'q' => $request->validated('q'),
            'groups' => SearchGroupResource::collection($groups)->resolve($request),
        ]);
    }
}
