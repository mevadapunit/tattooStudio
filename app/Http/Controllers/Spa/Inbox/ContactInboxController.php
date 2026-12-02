<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Inbox;

use App\Domain\PublicSite\Queries\ContactInboxQuery;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Inbox\BulkDeleteContactRequest;
use App\Http\Requests\Spa\Inbox\DeleteInboxItemRequest;
use App\Http\Requests\Spa\Inbox\ListInboxRequest;
use App\Http\Requests\Spa\Inbox\ShowInboxItemRequest;
use App\Http\Resources\Spa\Inbox\ContactMessageResource;
use App\Models\ContactUs;
use Illuminate\Http\JsonResponse;

/** Admin › Contact inbox (tattoome-next modules/showcase/contact.ts): messages from the public "Contact us" form. */
final class ContactInboxController extends SpaController
{
    private const SORT = ['createdAt' => 'created_at', 'fullName' => 'vFullName', 'email' => 'vEmail', 'id' => 'iContactUsId'];

    public function __construct(private readonly ContactInboxQuery $query) {}

    public function index(ListInboxRequest $request): JsonResponse
    {
        $q = $this->query->build(
            (string) $request->validated('userType', 'all'),
            $request->validated('from'),
            $request->validated('to'),
            (string) $request->validated('q', ''),
        );

        return response()->json($this->paginate($q, $request, self::SORT, fn (ContactUs $m) => (new ContactMessageResource($m))->resolve($request), '-createdAt'));
    }

    public function counts(ListInboxRequest $request): JsonResponse
    {
        return response()->json($this->query->counts());
    }

    public function show(ShowInboxItemRequest $request): JsonResponse
    {
        return response()->json((new ContactMessageResource($request->row()))->resolve($request));
    }

    public function destroy(DeleteInboxItemRequest $request): JsonResponse
    {
        $request->row()->delete();

        return $this->ok(['message' => 'Message deleted.']);
    }

    public function bulkDelete(BulkDeleteContactRequest $request): JsonResponse
    {
        $deleted = ContactUs::query()->whereIn('iContactUsId', $request->ids())->delete();

        return response()->json(['deleted' => $deleted, 'message' => $deleted.' message'.($deleted === 1 ? '' : 's').' deleted.']);
    }
}
