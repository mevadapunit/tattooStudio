<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Notifications;

use App\Domain\Notifications\Services\NotificationInbox;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\Notifications\DeleteNotificationsRequest;
use App\Http\Requests\Spa\Notifications\ListNotificationsRequest;
use App\Http\Resources\Spa\Notifications\NotificationResource;
use App\Models\Notification;
use App\Policies\NotificationPolicy;
use Illuminate\Http\JsonResponse;

/**
 * In-app notifications for whoever is signed in (all roles, front desk included): inbox page,
 * header bell and live updates. Always scoped to the current user (NotificationInbox + policy).
 */
final class NotificationController extends SpaController
{
    public function __construct(private readonly NotificationInbox $inbox, private readonly NotificationPolicy $policy) {}

    public function index(ListNotificationsRequest $request): JsonResponse
    {
        $query = $this->inbox->query($this->user(), $request->unreadOnly(), $request->search());
        $page = $this->paginate($query, $request, ['createdAt' => 'created_at'], fn (Notification $n): array => (new NotificationResource($n))->resolve($request), '-createdAt');

        return response()->json($page + ['unread' => $this->inbox->unread($this->user())]);
    }

    /** Bell: unread count + the latest few. */
    public function summary(): JsonResponse
    {
        return response()->json([
            'unread' => $this->inbox->unread($this->user()),
            'latest' => NotificationResource::collection($this->inbox->latest($this->user()))->resolve(),
        ]);
    }

    public function unreadCount(): JsonResponse
    {
        return response()->json(['count' => $this->inbox->unread($this->user())]);
    }

    public function read(int $id): JsonResponse
    {
        $this->inbox->markRead($this->own($id));

        return $this->ok(['unread' => $this->inbox->unread($this->user())]);
    }

    public function readAll(): JsonResponse
    {
        $updated = $this->inbox->markAllRead($this->user());

        return $this->ok(['updated' => $updated, 'unread' => 0]);
    }

    public function destroy(DeleteNotificationsRequest $request): JsonResponse
    {
        $deleted = $this->inbox->delete($this->user(), $request->ids());

        return $this->ok(['deleted' => $deleted, 'unread' => $this->inbox->unread($this->user())]);
    }

    public function destroyOne(int $id): JsonResponse
    {
        $this->own($id)->delete();

        return $this->ok(['deleted' => 1, 'unread' => $this->inbox->unread($this->user())]);
    }

    /** The user's own notification, or 404 (never 403: other users' ids don't exist for them). */
    private function own(int $id): Notification
    {
        $n = $this->inbox->find($this->user(), $id);
        if ($n === null || ! $this->policy->update($this->user(), $n)) {
            $this->notFound('This notification');
        }

        return $n;
    }
}
