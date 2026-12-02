<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Customer;

use App\Domain\Customer\Services\ArtistDirectory;
use App\Domain\Customer\Services\BodyZones;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Customer\ArtistSearchRequest;
use App\Http\Requests\Spa\Customer\CustomerRequest;
use Illuminate\Http\JsonResponse;

/** Find an artist inside the customer panel: search, image search, profile, gallery, filter lookups. */
final class ArtistController extends SpaController
{
    public function __construct(private readonly ArtistDirectory $directory) {}

    public function index(ArtistSearchRequest $request): JsonResponse
    {
        return response()->json($this->directory->searchArtists($request->filters()));
    }

    public function images(ArtistSearchRequest $request): JsonResponse
    {
        return response()->json($this->directory->searchImages($request->filters()));
    }

    public function lookups(CustomerRequest $request, BodyZones $zones): JsonResponse
    {
        return response()->json($this->directory->lookups($zones));
    }

    public function show(CustomerRequest $request, int $id): JsonResponse
    {
        return response()->json($this->directory->profile($id));
    }

    public function artworks(CustomerRequest $request, int $id): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $size = min(48, max(1, (int) $request->query('pageSize', 12)));

        return response()->json($this->directory->artworks($id, $page, $size));
    }
}
