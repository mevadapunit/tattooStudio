<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Artists;

use App\Domain\People\Queries\ArtistRequestInbox;
use App\Domain\People\Services\ArtistRequestDecisions;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\People\Artists\ArtistRequestAccessRequest;
use App\Http\Requests\Spa\People\Artists\ArtistRequestRejectRequest;
use App\Http\Resources\Spa\People\Artists\ArtistRequestResource;
use App\Models\ArtistAccountRequest;
use Illuminate\Http\JsonResponse;

/** Admin › Artist requests (tattoome-next /admin/artist-requests): inbox, counts, approve, reject, delete. */
final class ArtistRequestController extends SpaController
{
    public function __construct(private readonly ArtistRequestInbox $inbox, private readonly ArtistRequestDecisions $decisions) {}

    public function index(ArtistRequestAccessRequest $request): JsonResponse
    {
        $status = (string) ($request->query('status') ?: 'all');
        $query = $this->inbox->search($request->query('q'));

        if ($status === 'all') {
            $page = $this->paginate($query, $request, ArtistRequestInbox::SORT, null, '-createdAt');
            $states = $this->inbox->statuses($page['data']);
            $page['data'] = collect($page['data'])->map(fn (ArtistAccountRequest $r): array => (new ArtistRequestResource($r, $states->get($r->id)))->resolve($request))->values();

            return response()->json($page);
        }

        // Derived status: the inbox is small, so filter in memory, then page.
        $all = $query->latest('created_at')->get();
        $states = $this->inbox->statuses($all);
        $rows = $all->filter(fn (ArtistAccountRequest $r): bool => $states->get($r->id)['status']->value === $status)->values();
        $pageSize = min(100, max(5, $request->integer('pageSize', 20)));
        $page = max(1, $request->integer('page', 1));

        return response()->json([
            'data' => $rows->forPage($page, $pageSize)->map(fn (ArtistAccountRequest $r): array => (new ArtistRequestResource($r, $states->get($r->id)))->resolve($request))->values(),
            'meta' => ['page' => $page, 'pageSize' => $pageSize, 'total' => $rows->count(), 'lastPage' => max(1, (int) ceil($rows->count() / $pageSize))],
        ]);
    }

    public function counts(ArtistRequestAccessRequest $request): JsonResponse
    {
        return response()->json($this->inbox->counts());
    }

    public function show(ArtistRequestAccessRequest $request): JsonResponse
    {
        $r = $request->artistRequest();

        return response()->json((new ArtistRequestResource($r, $this->inbox->statuses([$r])->get($r->id)))->resolve($request));
    }

    public function approve(ArtistRequestAccessRequest $request): JsonResponse
    {
        return $this->ok($this->decisions->approve($request->artistRequest()));
    }

    public function reject(ArtistRequestRejectRequest $request): JsonResponse
    {
        $this->decisions->reject($request->artistRequest(), $request->reason());

        return $this->ok(['message' => 'Request rejected and the requester was notified.']);
    }

    public function destroy(ArtistRequestAccessRequest $request): JsonResponse
    {
        $this->decisions->delete($request->artistRequest());

        return $this->ok(['message' => 'Artist request deleted.']);
    }
}
