<?php

declare(strict_types=1);

namespace App\Domain\People\Queries;

use App\Domain\People\Enums\ActivityAction;
use App\Domain\People\Enums\ArtistRequestStatus;
use App\Domain\People\Services\ActivityLog;
use App\Models\ArtistAccountRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Admin › Artist requests. The table has no status column, so the state is derived: onboarded when
 * an artist with that email exists, otherwise the latest approve / reject in the activity log.
 */
final class ArtistRequestInbox
{
    public const SORT = ['createdAt' => 'created_at', 'name' => 'first_name', 'email' => 'email'];

    public function __construct(private readonly ActivityLog $activity) {}

    /** @return Builder<ArtistAccountRequest> */
    public function search(?string $q): Builder
    {
        $q = trim((string) $q);

        return ArtistAccountRequest::query()->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w->where('first_name', 'like', "%{$q}%")
            ->orWhere('last_name', 'like', "%{$q}%")
            ->orWhere('email', 'like', "%{$q}%")
            ->orWhere('username', 'like', "%{$q}%")
            ->orWhere('phone', 'like', "%{$q}%")));
    }

    /**
     * @param  iterable<ArtistAccountRequest>  $requests
     * @return Collection<int, array{status: ArtistRequestStatus, decidedAt: string|null, artistId: int|null, reason: string|null}> keyed by request id
     */
    public function statuses(iterable $requests): Collection
    {
        $requests = collect($requests);
        if ($requests->isEmpty()) {
            return collect();
        }
        $artists = User::query()->where('type', 'artist')
            ->whereIn('email', $requests->pluck('email')->map(fn ($e): string => strtolower((string) $e))->all())
            ->pluck('id', 'email')->mapWithKeys(fn ($id, $email): array => [strtolower((string) $email) => (int) $id]);
        $decisions = $this->activity->latestDecisions($requests->pluck('id')->map(fn ($id): int => (int) $id)->all());

        return $requests->mapWithKeys(function (ArtistAccountRequest $r) use ($artists, $decisions): array {
            $artistId = $artists[strtolower((string) $r->email)] ?? null;
            $log = $decisions->get($r->id);
            $status = match (true) {
                $artistId !== null => ArtistRequestStatus::Onboarded,
                $log?->action === ActivityAction::RequestApprove->value => ArtistRequestStatus::Approved,
                $log?->action === ActivityAction::RequestReject->value => ArtistRequestStatus::Rejected,
                default => ArtistRequestStatus::New,
            };

            return [$r->id => [
                'status' => $status,
                'decidedAt' => $log?->created_at?->format('Y-m-d\TH:i:s'),
                'artistId' => $artistId,
                'reason' => is_array($log?->meta) ? ($log->meta['reason'] ?? null) : null,
            ]];
        });
    }

    public function statusOf(ArtistAccountRequest $r): ArtistRequestStatus
    {
        return $this->statuses([$r])->get($r->id)['status'];
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $counts = ['all' => 0, 'new' => 0, 'approved' => 0, 'rejected' => 0, 'onboarded' => 0];
        foreach ($this->statuses(ArtistAccountRequest::query()->get(['id', 'email'])) as $s) {
            $counts['all']++;
            $counts[$s['status']->value]++;
        }

        return $counts;
    }
}
