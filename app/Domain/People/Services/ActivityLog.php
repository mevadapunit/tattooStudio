<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\People\Enums\ActivityAction;
use App\Models\Spa\People\ActivityLogEntry;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Audit trail for staff actions on people (people_activity_logs). Every entry is also written to
 * the application log, so "Sign in as" stays traceable even if the table is unavailable.
 */
final class ActivityLog
{
    public const ARTIST = 'user';

    public const REQUEST = 'artist_request';

    public function __construct(private readonly Request $request) {}

    /** @param array<string, mixed> $meta */
    public function record(ActivityAction $action, string $entity, int $entityId, array $meta = [], ?User $actor = null): void
    {
        $actor ??= SpaSession::user();
        $entry = [
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'action' => $action->value,
            'entity' => $entity,
            'entity_id' => $entityId,
            'meta' => $meta ?: null,
            'ip' => $this->request->ip(),
            'created_at' => now(),
        ];
        Log::info("people.{$action->value}", ['entity' => $entity, 'id' => $entityId, 'actor' => $actor?->id, 'meta' => $meta]);
        try {
            ActivityLogEntry::query()->create($entry);
        } catch (\Throwable $e) {
            Log::warning('people activity log not written: '.$e->getMessage());
        }
    }

    /** @return Collection<int, ActivityLogEntry> newest first */
    public function for(string $entity, int $entityId, int $limit = 40): Collection
    {
        return ActivityLogEntry::query()->where('entity', $entity)->where('entity_id', $entityId)
            ->latest('created_at')->latest('id')->limit($limit)->get();
    }

    /**
     * Latest approve / reject per request id.
     *
     * @param  list<int>  $ids
     * @return Collection<int, ActivityLogEntry> keyed by entity_id
     */
    public function latestDecisions(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        return ActivityLogEntry::query()->where('entity', self::REQUEST)->whereIn('entity_id', $ids)
            ->whereIn('action', [ActivityAction::RequestApprove->value, ActivityAction::RequestReject->value])
            ->orderByDesc('created_at')->orderByDesc('id')->get()
            ->unique('entity_id')->keyBy('entity_id');
    }
}
