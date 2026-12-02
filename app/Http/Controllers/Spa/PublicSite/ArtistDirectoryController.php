<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\PublicSite;

use App\core\placement\PlacementInterface;
use App\core\style\StyleInterface;
use App\core\subject\SubjectInterface;
use App\Domain\PublicSite\Queries\ArtistLocatorQuery;
use App\Domain\PublicSite\Queries\PublicArtistQuery;
use App\Domain\PublicSite\Services\ArtistDirectorySearch;
use App\Domain\PublicSite\Services\ArtistProfilePresenter;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\PublicSite\ArtistSearchRequest;
use App\Http\Requests\Spa\PublicSite\LocatorRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public artist pages (no sign-in; tattoome-next modules/public/site-artists.ts): directory (/artist-profile),
 * profile (/a/{slug}) with its gallery, and the map locator (/artist-locator). Active artists not on hold only.
 */
final class ArtistDirectoryController extends SpaController
{
    public function __construct(private readonly PublicArtistQuery $artists) {}

    /** Filter options: styles, subjects, placements, distances. */
    public function lookups(StyleInterface $styles, SubjectInterface $subjects, PlacementInterface $placements): JsonResponse
    {
        $pick = fn ($rows) => $rows->map(fn ($r) => ['id' => $r->id, 'title' => trim((string) $r->title)])->values();

        return $this->cached([
            'styles' => $pick($styles->getAllStyle()),
            'subjects' => $pick($subjects->getAllSubjects()),
            'placements' => $pick($placements->getAllPlacements()),
            'distances' => array_map('intval', ArtistDirectorySearch::MILES),
        ]);
    }

    public function index(ArtistSearchRequest $request, ArtistDirectorySearch $search): JsonResponse
    {
        return $this->cached($search->search($request->filters()));
    }

    public function show(string $username, ArtistProfilePresenter $presenter): JsonResponse
    {
        return $this->cached($presenter->present($this->artist($username)));
    }

    /** Gallery pages (legacy /artist/{username}/artworks/load-more): public pieces, newest first. */
    public function artworks(string $username, Request $request, ArtistProfilePresenter $presenter): JsonResponse
    {
        $page = max(1, min(500, (int) $request->query('page', 1)));
        $size = max(1, min(48, (int) $request->query('pageSize', 12)));

        return $this->cached($presenter->artworks($this->artist($username), $page, $size));
    }

    public function locator(LocatorRequest $request, ArtistLocatorQuery $locator): JsonResponse
    {
        $lat = $request->validated('lat');
        $lng = $request->validated('lng');

        return $this->cached($locator->find(
            (string) ($request->validated('zip') ?? ''),
            (int) ($request->validated('miles') ?? 50),
            $lat !== null ? (float) $lat : null,
            $lng !== null ? (float) $lng : null,
        ));
    }

    private function artist(string $username): User
    {
        return $this->artists->find(rawurldecode($username)) ?? $this->notFound('This artist');
    }

    /** Public data: short shared cache, so an artist put on hold drops out within a minute. */
    private function cached(array $payload): JsonResponse
    {
        return response()->json($payload)->header('Cache-Control', 'public, max-age=60, stale-while-revalidate=300');
    }
}
