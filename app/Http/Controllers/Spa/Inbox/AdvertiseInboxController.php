<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Inbox;

use App\Domain\PublicSite\Actions\DecideAdvertiseRequest as Decide;
use App\Domain\PublicSite\Actions\DeleteAdvertiseRequest;
use App\Domain\PublicSite\Queries\AdvertiseInboxQuery;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Inbox\DecideAdvertiseRequest;
use App\Http\Requests\Spa\Inbox\DeleteInboxItemRequest;
use App\Http\Requests\Spa\Inbox\ListInboxRequest;
use App\Http\Requests\Spa\Inbox\ShowInboxItemRequest;
use App\Http\Resources\Spa\Inbox\AdvertiseRequestResource;
use App\Models\AdvertiseHere;
use Illuminate\Http\JsonResponse;

/** Admin › Advertise requests (tattoome-next modules/showcase/advertise.ts): approve, reject or delete "Advertise here" requests. */
final class AdvertiseInboxController extends SpaController
{
    private const SORT = ['createdAt' => 'created_at', 'companyName' => 'company_name', 'contactPerson' => 'contact_person', 'id' => 'id'];

    public function __construct(private readonly AdvertiseInboxQuery $query) {}

    public function index(ListInboxRequest $request): JsonResponse
    {
        $q = $this->query->build((string) $request->validated('status', 'all'), (string) $request->validated('q', ''));

        return response()->json($this->paginate($q, $request, self::SORT, fn (AdvertiseHere $a) => (new AdvertiseRequestResource($a))->resolve($request), '-createdAt'));
    }

    public function counts(ListInboxRequest $request): JsonResponse
    {
        return response()->json($this->query->counts());
    }

    public function show(ShowInboxItemRequest $request): JsonResponse
    {
        return response()->json((new AdvertiseRequestResource($request->row()))->resolve($request));
    }

    public function approve(DecideAdvertiseRequest $request, Decide $decide): JsonResponse
    {
        return $this->decide($request, $decide, true);
    }

    public function reject(DecideAdvertiseRequest $request, Decide $decide): JsonResponse
    {
        return $this->decide($request, $decide, false);
    }

    public function destroy(DeleteInboxItemRequest $request, DeleteAdvertiseRequest $delete): JsonResponse
    {
        /** @var AdvertiseHere $ad */
        $ad = $request->row();
        $delete->handle($ad);

        return $this->ok(['message' => 'Request deleted.']);
    }

    private function decide(DecideAdvertiseRequest $request, Decide $decide, bool $approve): JsonResponse
    {
        /** @var AdvertiseHere $ad */
        $ad = $request->row();
        $mailed = $decide->handle($ad, $approve);

        return response()->json((new AdvertiseRequestResource($ad->refresh()))->resolve($request) + [
            'mailed' => $mailed,
            'message' => 'Request '.($approve ? 'approved' : 'rejected').'.'.($mailed ? ' The submitter has been emailed.' : ''),
        ]);
    }
}
