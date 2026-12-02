<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\People\Enums\ActivityAction;
use App\Domain\People\Enums\ArtistRequestStatus;
use App\Domain\People\Exceptions\PeopleFailure;
use App\Domain\People\Queries\ArtistRequestInbox;
use App\Models\ArtistAccountRequest;

/**
 * Approve / reject / delete a "Join as an artist" request. Approving emails the requester, then the
 * admin finishes on the prefilled "Create artist" form, which sends the set-password link.
 */
final class ArtistRequestDecisions
{
    public function __construct(
        private readonly ArtistRequestInbox $inbox,
        private readonly PeopleMailer $mailer,
        private readonly ActivityLog $activity,
    ) {}

    /** @return array{message: string, createUrl: string} */
    public function approve(ArtistAccountRequest $r): array
    {
        $status = $this->inbox->statusOf($r);
        $createUrl = "/admin/artists/new?request={$r->id}";
        if ($status === ArtistRequestStatus::Onboarded) {
            throw PeopleFailure::conflict("{$r->first_name} already has an artist account.");
        }
        if ($status === ArtistRequestStatus::Approved) {
            return ['message' => 'Already approved. Finish creating their account.', 'createUrl' => $createUrl];
        }
        $this->mailer->requestApproved($r);
        $this->activity->record(ActivityAction::RequestApprove, ActivityLog::REQUEST, (int) $r->id);

        return ['message' => "{$r->first_name} has been notified. Finish creating their account.", 'createUrl' => $createUrl];
    }

    public function reject(ArtistAccountRequest $r, ?string $reason): void
    {
        $status = $this->inbox->statusOf($r);
        if ($status === ArtistRequestStatus::Onboarded) {
            throw PeopleFailure::conflict("{$r->first_name} already has an artist account.");
        }
        if ($status === ArtistRequestStatus::Rejected) {
            throw PeopleFailure::conflict('This request was already rejected.');
        }
        $this->mailer->requestRejected($r, $reason);
        $this->activity->record(ActivityAction::RequestReject, ActivityLog::REQUEST, (int) $r->id, ['reason' => $reason]);
    }

    public function delete(ArtistAccountRequest $r): void
    {
        $email = $r->email;
        $id = (int) $r->id;
        $r->delete();
        $this->activity->record(ActivityAction::RequestDelete, ActivityLog::REQUEST, $id, ['email' => $email]);
    }
}
